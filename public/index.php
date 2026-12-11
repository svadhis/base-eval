<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/Database.php';
require_once dirname(__DIR__) . '/src/Entity/City.php';
require_once dirname(__DIR__) . '/src/Entity/Room.php';
require_once dirname(__DIR__) . '/src/Entity/MeetingRoom.php';
require_once dirname(__DIR__) . '/src/Entity/TrainingRoom.php';
require_once dirname(__DIR__) . '/src/Entity/Booking.php';
require_once dirname(__DIR__) . '/src/Repository/CityRepository.php';
require_once dirname(__DIR__) . '/src/Repository/RoomRepository.php';
require_once dirname(__DIR__) . '/src/Repository/BookingRepository.php';

use App\Config\Database;
use App\Entity\Booking;
use App\Entity\Room;
use App\Repository\BookingRepository;
use App\Repository\CityRepository;
use App\Repository\RoomRepository;

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatPrice(float $amount): string
{
    return number_format($amount, 2, ',', ' ') . ' €';
}

$connection = Database::getConnection();
$cityRepository = new CityRepository($connection);
$roomRepository = new RoomRepository($connection);
$bookingRepository = new BookingRepository($connection);

$cities = $cityRepository->findAll();
$activeCity = $cities[0] ?? null;

if (isset($_GET['city_id'])) {
    $requestedCityId = filter_var($_GET['city_id'], FILTER_VALIDATE_INT);
    if ($requestedCityId !== false && $requestedCityId > 0) {
        $foundCity = $cityRepository->findById($requestedCityId);
        if ($foundCity !== null) {
            $activeCity = $foundCity;
        }
    }
}

$validationErrors = [];
$submittedRoomId = '';
$submittedBookerName = '';
$submittedHoursCount = '2';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $activeCity !== null) {
    $submittedRoomId = (string) ($_POST['room_id'] ?? '');
    $submittedBookerName = trim((string) ($_POST['booker_name'] ?? ''));
    $submittedHoursCount = (string) ($_POST['hours_count'] ?? '');

    $roomId = filter_var($submittedRoomId, FILTER_VALIDATE_INT);
    $hoursCount = filter_var($submittedHoursCount, FILTER_VALIDATE_INT);

    $selectedRoom = null;
    if ($roomId === false || $roomId <= 0) {
        $validationErrors[] = 'Veuillez sélectionner une salle valide.';
    } else {
        $selectedRoom = $roomRepository->findById($roomId);
        if ($selectedRoom === null || $selectedRoom->getCityId() !== $activeCity->getId()) {
            $validationErrors[] = 'La salle sélectionnée est introuvable pour cette ville.';
        } elseif (!$selectedRoom->isAvailable()) {
            $validationErrors[] = 'Cette salle est déjà réservée pour aujourd\'hui.';
        }
    }

    $nameLength = mb_strlen($submittedBookerName);
    if ($submittedBookerName === '' || $nameLength < 2 || $nameLength > 100) {
        $validationErrors[] = 'Le nom du réservataire doit contenir entre 2 et 100 caractères.';
    }

    if ($hoursCount === false || $hoursCount < 1 || $hoursCount > 8) {
        $validationErrors[] = 'La durée de réservation doit être un nombre entier compris entre 1 et 8 heures.';
    }

    if ($validationErrors === [] && $selectedRoom !== null) {
        $booking = new Booking(
            $selectedRoom->getId(),
            $submittedBookerName,
            date('Y-m-d'),
            $hoursCount
        );
        $bookingRepository->create($booking);

        header('Location: index.php?city_id=' . $activeCity->getId() . '&booked=1');
        exit;
    }
}

$rooms = $activeCity !== null ? $roomRepository->findByCity($activeCity->getId()) : [];
$availableRooms = array_values(
    array_filter($rooms, static fn (Room $room): bool => $room->isAvailable())
);
$bookingConfirmed = isset($_GET['booked']) && $_GET['booked'] === '1';
$roomsCount = count($rooms);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réservation d'espaces de travail</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header class="site-header">
        <div class="header-inner">
            <a class="brand-title" href="index.php">Espaces de Travail</a>
            <nav class="city-nav" aria-label="Navigation par ville">
                <?php foreach ($cities as $city): ?>
                    <?php $isActive = $activeCity !== null && $city->getId() === $activeCity->getId(); ?>
                    <a
                        href="index.php?city_id=<?= $city->getId() ?>"
                        class="city-link<?= $isActive ? ' active' : '' ?>"
                        <?= $isActive ? 'aria-current="page"' : '' ?>
                    >
                        <?= escapeHtml($city->getName()) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>

    <main class="page-container">
        <?php if ($activeCity !== null): ?>
            <section class="city-overview">
                <h1><?= escapeHtml($activeCity->getName()) ?></h1>
                <p class="city-postal-code">Code postal : <?= escapeHtml($activeCity->getPostalCode()) ?></p>
            </section>

            <?php if ($bookingConfirmed): ?>
                <div class="alert alert-success" role="status">
                    Votre réservation a bien été enregistrée pour la journée d'aujourd'hui.
                </div>
            <?php endif; ?>

            <section class="catalog-section" aria-labelledby="rooms-heading">
                <div class="catalog-toolbar">
                    <div class="toolbar-heading">
                        <h2 id="rooms-heading">Salles disponibles dans la ville</h2>
                        <p id="room-counter" class="room-counter" aria-live="polite">
                            <?= $roomsCount ?> <?= $roomsCount > 1 ? 'salles affichées' : 'salle affichée' ?>
                        </p>
                    </div>
                    <div class="filter-group" role="group" aria-label="Filtrer les salles">
                        <button type="button" class="filter-button active" data-filter="all" aria-pressed="true">
                            Toutes
                        </button>
                        <button type="button" class="filter-button" data-filter="available" aria-pressed="false">
                            Disponibles uniquement
                        </button>
                        <button type="button" class="filter-button" data-filter="large" aria-pressed="false">
                            +10 places
                        </button>
                    </div>
                </div>

                <div id="rooms-grid" class="rooms-grid">
                    <?php foreach ($rooms as $room): ?>
                        <article
                            class="room-card<?= $room->isAvailable() ? '' : ' room-card-unavailable' ?>"
                            data-available="<?= $room->isAvailable() ? '1' : '0' ?>"
                            data-capacity="<?= $room->getCapacity() ?>"
                        >
                            <div class="room-card-header">
                                <div>
                                    <p class="room-category"><?= escapeHtml($room->getCategoryLabel()) ?></p>
                                    <h3 class="room-name"><?= escapeHtml($room->getName()) ?></h3>
                                </div>
                                <span class="status-badge <?= $room->isAvailable() ? 'status-available' : 'status-booked' ?>">
                                    <?= $room->isAvailable() ? 'Disponible' : 'Réservée aujourd\'hui' ?>
                                </span>
                            </div>

                            <dl class="room-details">
                                <div class="room-detail-row">
                                    <dt>Capacité</dt>
                                    <dd><?= $room->getCapacity() ?> places</dd>
                                </div>
                                <div class="room-detail-row">
                                    <dt>Équipement</dt>
                                    <dd><?= escapeHtml($room->getEquipmentSummary()) ?></dd>
                                </div>
                                <div class="room-detail-row">
                                    <dt>Tarif horaire</dt>
                                    <dd><?= escapeHtml(formatPrice($room->getHourlyRate())) ?> / h</dd>
                                </div>
                                <div class="room-detail-row room-detail-highlight">
                                    <dt>Estimation demi-journée (4h)</dt>
                                    <dd><?= escapeHtml(formatPrice($room->calculateTotalCost(4))) ?></dd>
                                </div>
                            </dl>
                        </article>
                    <?php endforeach; ?>
                </div>

                <p id="empty-filter-message" class="empty-state" hidden>
                    Aucune salle ne correspond au filtre sélectionné.
                </p>
            </section>

            <section class="booking-section" aria-labelledby="booking-heading">
                <div class="booking-card">
                    <h2 id="booking-heading">Réserver une salle à <?= escapeHtml($activeCity->getName()) ?></h2>
                    <p class="pricing-notice">
                        Tarification : les salles de réunion bénéficient d'une réduction de 10 % au-delà de 4 heures de réservation. Les salles de formation incluent un forfait fixe de préparation technique de 45,00 €.
                    </p>

                    <?php if ($validationErrors !== []): ?>
                        <div class="alert alert-error" role="alert">
                            <ul>
                                <?php foreach ($validationErrors as $errorMessage): ?>
                                    <li><?= escapeHtml($errorMessage) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <?php if ($availableRooms === []): ?>
                        <p class="empty-state">
                            Toutes les salles de cette ville sont réservées pour aujourd'hui.
                        </p>
                    <?php else: ?>
                        <form
                            id="booking-form"
                            class="booking-form"
                            method="post"
                            action="index.php?city_id=<?= $activeCity->getId() ?>"
                        >
                            <div class="form-field">
                                <label for="room_id">Salle disponible</label>
                                <select id="room_id" name="room_id" required>
                                    <option value="">Sélectionnez une salle</option>
                                    <?php foreach ($availableRooms as $availableRoom): ?>
                                        <option
                                            value="<?= $availableRoom->getId() ?>"
                                            data-hourly-rate="<?= escapeHtml(number_format($availableRoom->getHourlyRate(), 2, '.', '')) ?>"
                                            data-room-type="<?= escapeHtml($availableRoom->getType()) ?>"
                                            <?= $submittedRoomId === (string) $availableRoom->getId() ? 'selected' : '' ?>
                                        >
                                            <?= escapeHtml($availableRoom->getName()) ?> — <?= escapeHtml($availableRoom->getCategoryLabel()) ?> (<?= $availableRoom->getCapacity() ?> places)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p id="room_id-feedback" class="field-feedback" aria-live="polite"></p>
                            </div>

                            <div class="form-field">
                                <label for="booker_name">Nom du réservataire</label>
                                <input
                                    type="text"
                                    id="booker_name"
                                    name="booker_name"
                                    required
                                    minlength="2"
                                    maxlength="100"
                                    autocomplete="name"
                                    placeholder="Ex. : Camille Laurent"
                                    value="<?= escapeHtml($submittedBookerName) ?>"
                                >
                                <p id="booker_name-feedback" class="field-feedback" aria-live="polite"></p>
                            </div>

                            <div class="form-field">
                                <label for="hours_count">Nombre d'heures (1 à 8)</label>
                                <input
                                    type="number"
                                    id="hours_count"
                                    name="hours_count"
                                    required
                                    min="1"
                                    max="8"
                                    step="1"
                                    value="<?= escapeHtml($submittedHoursCount) ?>"
                                >
                                <p id="hours_count-feedback" class="field-feedback" aria-live="polite"></p>
                            </div>

                            <div id="booking-estimate" class="booking-estimate" aria-live="polite">
                                <div class="estimate-info">
                                    <p class="estimate-label">Estimation tarifaire</p>
                                    <p id="estimate-breakdown" class="estimate-breakdown">
                                        Sélectionnez une salle et une durée valide pour afficher le détail du calcul.
                                    </p>
                                </div>
                                <p id="estimate-total" class="estimate-total">—</p>
                            </div>

                            <div class="form-actions">
                                <button type="submit" class="submit-button">Confirmer la réservation</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </section>
        <?php else: ?>
            <p class="empty-state">Aucune ville n'est actuellement configurée.</p>
        <?php endif; ?>
    </main>

    <footer class="site-footer">
        <p>Plateforme interne de réservation d'espaces de travail</p>
    </footer>

    <script src="app.js" defer></script>
</body>
</html>
