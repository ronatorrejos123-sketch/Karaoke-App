<?php
require_once __DIR__ . '/../app/core/autoloader.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$dashboardController = new DashboardController();
$user_stats = $dashboardController->get_user_stats($_SESSION['user_id']);
$recent_activity = $dashboardController->get_recent_activity($_SESSION['user_id']);
$favorite_songs = $dashboardController->get_favorite_songs($_SESSION['user_id']);

$page_title = 'Dashboard - Karaoke Web App';
include __DIR__ . '/../app/views/layouts/header.php';
?>

<h2 class="mb-4">Welcome, <?php echo $_SESSION['username']; ?>!</h2>
        <div class="row">
            <!-- User Profile & Stats -->
            <div class="col-md-4">
                <div class="card mb-4">
                    <div class="card-header">
                        Profile
                    </div>
                    <div class="card-body text-center">
                        <img src="uploads/avatars/<?php echo $user_stats['avatar']; ?>" class="rounded-circle mb-3" width="100" height="100" alt="Avatar">
                        <h4><?php echo $_SESSION['username']; ?></h4>
                        <a href="profile.php" class="btn btn-primary btn-sm">Edit Profile</a>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        Personal Statistics
                    </div>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Songs Sung
                            <span class="badge badge-primary badge-pill"><?php echo $user_stats['songs_sung']; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Average Score
                            <span class="badge badge-primary badge-pill"><?php echo $user_stats['avg_score']; ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            Highest Score
                            <span class="badge badge-primary badge-pill"><?php echo $user_stats['high_score']; ?></span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-md-8">
                <!-- Performance Graph -->
                <div class="card mb-4">
                    <div class="card-header">
                        Performance Tracking
                    </div>
                    <div class="card-body">
                        <canvas id="performanceChart"></canvas>
                    </div>
                </div>

                <!-- Favorite Songs -->
                <div class="card mb-4">
                    <div class="card-header">
                        Favorite Songs
                    </div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($favorite_songs as $song): ?>
                            <a href="sing.php?id=<?php echo $song['id']; ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <strong><?php echo htmlspecialchars($song['title']); ?></strong>
                                    <small class="d-block text-muted"><?php echo htmlspecialchars($song['artist']); ?></small>
                                </div>
                                <span class="badge badge-info">Played <?php echo $song['play_count']; ?> times</span>
                            </a>
                        <?php endforeach; ?>
                        <?php if (empty($favorite_songs)): ?>
                            <div class="list-group-item">You have no favorite songs yet.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        Recent Activity
                    </div>
                    <div class="table-responsive">
                        <table class="table table-striped mb-0">
                            <thead>
                                <tr>
                                    <th>Song</th>
                                    <th>Artist</th>
                                    <th>Score</th>
                                    <th>Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_activity as $activity): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($activity['title']); ?></td>
                                        <td><?php echo htmlspecialchars($activity['artist']); ?></td>
                                        <td><?php echo $activity['score']; ?></td>
                                        <td><?php echo date("Y-m-d H:i", strtotime($activity['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($recent_activity)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center">No recent activity.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Performance Chart
    var ctx = document.getElementById('performanceChart').getContext('2d');
    var performanceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode(array_column($user_stats['score_history'], 'date')); ?>,
            datasets: [{
                label: 'Score',
                data: <?php echo json_encode(array_column($user_stats['score_history'], 'score')); ?>,
                backgroundColor: 'rgba(0, 123, 255, 0.1)',
                borderColor: 'rgba(0, 123, 255, 1)',
                borderWidth: 2,
                tension: 0.3
            }]
        },
        options: {
            scales: {
                y: {
                    beginAtZero: true,
                    max: 100
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
</script>

<?php include __DIR__ . '/../app/views/layouts/footer.php'; ?>
