<?php
// ── 1. Connect ──────────────────────────────────────────────
require __DIR__ . '/db.php';
// ── 2. Query ─────────────────────────────────────────────────
// Use one of your Phase 5A JOIN queries here
$sql = "SELECT p.pkmnName, t.TypeName, p.Hp, p.Attack, p.Defense, p.SpeAtt, p.SpeDef, p.Speed
FROM Pokemon p
INNER JOIN Pokemon_Types pt ON p.PkmnID = pt.PkmnID
INNER JOIN Types t ON t.TypeId = pt.TypeId
WHERE t.TypeName = 'FIRE'
GROUP BY  p.pkmnName, p.Hp, p.Attack, p.Defense, p.SpeAtt, p.SpeDef, p.Speed";
try {
$stmt = $pdo->prepare($sql);
$stmt->execute();
$pokemon = $stmt->fetchAll();
} catch (PDOException $e) {
error_log($e->getMessage());
$pokemon = [];
$error = 'Could not load pokemon. Please try again.';
}
?>

<!DOCTYPE html>
<html lang='en'>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width, initial-scale=1'>
<title>Pokemon Info | Pokedex</title>
<style>
body { font-family: Arial, sans-serif; margin: 2rem; color: #333; }
h1 { color: #2c7873; }
table { border-collapse: collapse; width: 100%; margin-top: 1rem; }
th { background: #065a82; color: white; padding: .5rem 1rem; text-align: left; }
td { padding: .5rem 1rem; border-bottom: 1px solid #ddd; }
tr:nth-child(even) { background: #f5f5f5; }
.no-results { color: #888; font-style: italic; margin-top: 1rem; }
.error { color: #c0392b; background: #fdf2f2; padding: .75rem; }
</style>
</head>
<body>
<h1>Pokedex</h1>
<?php if (isset($_GET['added'])): ?>
    <p style="color: green;">Pokemon added successfully!</p>
<?php endif; ?>
<p>Showing all pokemon with thier information.</p>
<?php if (isset($error)): ?>
<p class='error'><?= htmlspecialchars($error) ?></p>
<?php elseif (empty($pokemon)): ?>
<p class='no-results'>No pokemon found.</p>
<?php else: ?>
<p><?= count($pokemon) ?> pokemon found.</p>


<table>
<thead>
<tr>
    <th>Pokemon</th>
    <th>Type</th>
    <th>Hp</th>
    <th>Attack</th>
    <th>Defense</th>
    <th>Special Attack</th>
    <th>Special Defens</th>
    <th>Speed</th>
</tr>
</thead>
<tbody>
<?php foreach ($pokemon as $row): ?>
<tr>
    <td><?= htmlspecialchars($row['pkmnName']) ?></td>
    <td><?= htmlspecialchars($row['TypeName']) ?></td>
    <td><?= htmlspecialchars($row['Hp']) ?></td>
    <td><?= htmlspecialchars($row['Attack'] ?? '') ?></td>
    <td><?= htmlspecialchars($row['Defense'] ?? '') ?></td>
    <td><?= htmlspecialchars($row['SpeAtt'] ?? '') ?></td>
    <td><?= htmlspecialchars($row['SpeDef'] ?? '') ?></td>
    <td><?= htmlspecialchars($row['Speed'] ?? '') ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</table>
<?php endif; ?>
</body>
</html>
<a href='insert.php'>Add New Record</a>
