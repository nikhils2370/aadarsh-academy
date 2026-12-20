<?php
require_once __DIR__ . '/_auth.php';
$pdo = db();
$results = $pdo->query("SELECT r.id,r.score,r.total_marks,r.submitted_at,u.full_name,u.email,q.title FROM quiz_results r INNER JOIN users u ON u.id=r.user_id INNER JOIN quizzes q ON q.id=r.quiz_id ORDER BY r.submitted_at DESC LIMIT 250")->fetchAll();
$avg = $pdo->query("SELECT AVG((score/NULLIF(total_marks,0))*100) FROM quiz_results")->fetchColumn();
$pageTitle = 'Quiz Results';
$activePage = 'results';
require __DIR__ . '/_layout_top.php';
?>
<section class="page-heading">
    <div>
        <div class="eyebrow">PERFORMANCE & PROGRESS</div>
        <h1>Quiz <em>results</em></h1>
        <p>Review student attempts, marks and assessment performance.</p>
    </div>
</section>
<section class="stat-grid results-stats">
    <article class="stat-card">
        <div class="stat-top"><span>Total attempts</span><span class="stat-icon">▥</span></div>
        <strong><?= count($results) ?></strong><small>Latest 250 submissions</small>
    </article>
    <article class="stat-card">
        <div class="stat-top"><span>Average score</span><span class="stat-icon green">％</span></div>
        <strong><?= $avg !== null ? number_format((float)$avg, 1) . '%' : '—' ?></strong><small>Across all quiz
            attempts</small>
    </article>
</section>
<section class="content-card">
    <div class="section-head">
        <div>
            <div class="eyebrow">SUBMISSIONS</div>
            <h2>Student quiz results</h2>
        </div><span class="soft-tag">Newest first</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Quiz</th>
                    <th>Score</th>
                    <th>Percentage</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$results): ?><tr>
                    <td colspan="5" class="empty-state">No quiz results yet. Once students submit quizzes, their results
                        will appear here.</td>
                </tr><?php endif; ?>
                <?php foreach ($results as $r): $percent = (int)$r['total_marks'] > 0 ? ((float)$r['score'] / (float)$r['total_marks']) * 100 : 0; ?>
                <tr>
                    <td>
                        <div class="person-cell"><span
                                class="mini-avatar"><?= h(strtoupper(substr($r['full_name'], 0, 1))) ?></span>
                            <div><b><?= h($r['full_name']) ?></b><small><?= h($r['email']) ?></small></div>
                        </div>
                    </td>
                    <td><?= h($r['title']) ?></td>
                    <td><b><?= h((string)$r['score']) ?> / <?= h((string)$r['total_marks']) ?></b></td>
                    <td>
                        <div class="score-cell">
                            <div class="score-track"><span style="width:<?= max(0, min(100, $percent)) ?>%"></span>
                            </div><b><?= number_format($percent, 1) ?>%</b>
                        </div>
                    </td>
                    <td><?= h(date('d M Y, h:i A', strtotime($r['submitted_at']))) ?></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>