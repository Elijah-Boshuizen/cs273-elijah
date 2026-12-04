<?php
// ── HANDLER (before HTML) ──────────────────────────────────
require __DIR__ . '/db.php';

$errors = [];

// Small helpers
function old(string $key): string {
    return htmlspecialchars($_POST[$key] ?? '');
}
function selected(string $key, $value): string {
    return (($_POST[$key] ?? '') == $value) ? 'selected' : '';
}

// Fixed choices (these match the values used in seed.sql)
$expGrowthChoices = ['Slow', 'Medium Slow', 'Medium Fast', 'Fast'];
$evStatChoices    = ['HP', 'Att', 'Def', 'Spe Att', 'Spe Def', 'Speed'];

// Load the lists for the dropdowns from the database
$types      = $pdo->query('SELECT TypeId, TypeName FROM Types ORDER BY TypeName')->fetchAll(PDO::FETCH_ASSOC);
$eggGroups  = $pdo->query('SELECT EggGroupID, GroupName FROM Egg_Groups ORDER BY GroupName')->fetchAll(PDO::FETCH_ASSOC);
$abilities  = $pdo->query('SELECT AbilityID, AbilityName FROM Abilities ORDER BY AbilityName')->fetchAll(PDO::FETCH_ASSOC);
$allPokemon = $pdo->query('SELECT PkmnName FROM Pokemon ORDER BY DexNum')->fetchAll(PDO::FETCH_COLUMN);

if (isset($_POST['submit_form'])) {
    $dexNum   = trim($_POST['dexNum'] ?? '');
    $name     = trim($_POST['pkmnName'] ?? '');
    $preEvo   = trim($_POST['preEvo'] ?? '');
    $weight   = trim($_POST['weight'] ?? '');
    $expGrow  = $_POST['expGrowth'] ?? '';
    $evStat   = $_POST['evStat'] ?? '';
    $type1    = $_POST['type1'] ?? '';
    $type2    = $_POST['type2'] ?? '';
    $egg1     = $_POST['egg1'] ?? '';
    $egg2     = $_POST['egg2'] ?? '';
    $abilityIds = $_POST['abilities'] ?? [];

    // Whole-number fields: field name => [label, min, max]
    $numberFields = [
        'hp'         => ['HP', 1, 255],
        'attack'     => ['Attack', 1, 255],
        'defense'    => ['Defense', 1, 255],
        'speAtt'     => ['Sp. Attack', 1, 255],
        'speDef'     => ['Sp. Defense', 1, 255],
        'speed'      => ['Speed', 1, 255],
        'catchRate'  => ['Catch rate', 1, 255],
        'heightFeet' => ['Height (feet)', 0, 99],
        'heightInch' => ['Height (inches)', 0, 11],
        'eggCycle'   => ['Egg cycles', 1, 255],
        'evIncrease' => ['EV increase', 0, 3],
    ];

    $nums = [];
    foreach ($numberFields as $field => [$label, $min, $max]) {
        $value = trim($_POST[$field] ?? '');
        if ($value === '' || !ctype_digit($value) || (int)$value < $min || (int)$value > $max) {
            $errors[] = "$label must be a whole number from $min to $max.";
        } else {
            $nums[$field] = (int)$value;
        }
    }

    if ($dexNum === '' || !ctype_digit($dexNum) || (int)$dexNum < 1) {
        $errors[] = 'Dex number must be a whole number of 1 or more.';
    }
    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if ($weight === '' || !is_numeric($weight) || (float)$weight < 0) {
        $errors[] = 'Weight must be a number (like 15.2).';
    }
    if (!in_array($expGrow, $expGrowthChoices, true)) {
        $errors[] = 'Pick an experience growth rate.';
    }
    if (!in_array($evStat, $evStatChoices, true)) {
        $errors[] = 'Pick an EV stat.';
    }
    if ($type1 === '') {
        $errors[] = 'Pick at least one type.';
    } elseif ($type1 === $type2) {
        $errors[] = 'Type 1 and Type 2 must be different.';
    }
    if ($egg1 === '') {
        $errors[] = 'Pick at least one egg group.';
    } elseif ($egg1 === $egg2) {
        $errors[] = 'Egg group 1 and egg group 2 must be different.';
    }
    if (count($abilityIds) < 1 || count($abilityIds) > 3) {
        $errors[] = 'Pick 1 to 3 abilities.';
    }

    if (empty($errors)) {
        try {
            // A transaction means all the inserts work, or none of them do
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                'INSERT INTO Pokemon
                    (DexNum, PkmnName, Hp, Attack, Defense, SpeAtt, SpeDef, Speed,
                     PreEvo, catchRate, Weight, HeightFeet, HeightInch,
                     ExpGrowth, EggCycle, EVStat, EVIncrease)
                 VALUES
                    (:dex, :name, :hp, :atk, :def, :spatk, :spdef, :speed,
                     :preevo, :catch, :weight, :hfeet, :hinch,
                     :expgrow, :eggcycle, :evstat, :evinc)'
            );
            $stmt->execute([
                ':dex'      => (int)$dexNum,
                ':name'     => $name,
                ':hp'       => $nums['hp'],
                ':atk'      => $nums['attack'],
                ':def'      => $nums['defense'],
                ':spatk'    => $nums['speAtt'],
                ':spdef'    => $nums['speDef'],
                ':speed'    => $nums['speed'],
                ':preevo'   => $preEvo === '' ? null : $preEvo,   // empty = NULL
                ':catch'    => $nums['catchRate'],
                ':weight'   => (float)$weight,
                ':hfeet'    => $nums['heightFeet'],
                ':hinch'    => $nums['heightInch'],
                ':expgrow'  => $expGrow,
                ':eggcycle' => $nums['eggCycle'],
                ':evstat'   => $evStat,
                ':evinc'    => $nums['evIncrease'],
            ]);

            // Get the ID MySQL gave the new Pokemon, for the link tables
            $newId = (int)$pdo->lastInsertId();

            // Types
            $typeStmt = $pdo->prepare('INSERT INTO Pokemon_Types (PkmnID, TypeId) VALUES (:id, :t)');
            foreach (array_filter([$type1, $type2]) as $t) {
                $typeStmt->execute([':id' => $newId, ':t' => (int)$t]);
            }

            // Egg groups
            $eggStmt = $pdo->prepare('INSERT INTO Pokemon_Egg_Groups (PkmnID, EggGroupID) VALUES (:id, :g)');
            foreach (array_filter([$egg1, $egg2]) as $g) {
                $eggStmt->execute([':id' => $newId, ':g' => (int)$g]);
            }

            // Abilities
            $abilityStmt = $pdo->prepare('INSERT INTO Pokemon_Abilities (PkmnID, AbilityID) VALUES (:id, :a)');
            foreach ($abilityIds as $a) {
                $abilityStmt->execute([':id' => $newId, ':a' => (int)$a]);
            }

            $pdo->commit();

            header('Location: read.php?added=1');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            // 1062 = duplicate value (the Dex number is probably already used)
            if ($e->getCode() == 23000) {
                $errors[] = 'That Dex number or name already exists.';
            } else {
                $errors[] = 'Database error.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Pokemon</title>
</head>
<body>
    <h1>Add New Pokemon</h1>

    <?php if (!empty($errors)): ?>
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="">
        <h2>Basics</h2>
        <p><label>Dex number:
            <input name="dexNum" required value="<?= old('dexNum') ?>">
        </label></p>
        <p><label>Name:
            <input name="pkmnName" required value="<?= old('pkmnName') ?>">
        </label></p>
        <p><label>Pre-evolution (leave blank if none):
            <select name="preEvo">
                <option value="">-- None --</option>
                <?php foreach ($allPokemon as $p): ?>
                    <option value="<?= htmlspecialchars($p) ?>" <?= selected('preEvo', $p) ?>>
                        <?= htmlspecialchars($p) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label></p>

        <h2>Stats</h2>
        <p><label>HP: <input name="hp" required value="<?= old('hp') ?>"></label></p>
        <p><label>Attack: <input name="attack" required value="<?= old('attack') ?>"></label></p>
        <p><label>Defense: <input name="defense" required value="<?= old('defense') ?>"></label></p>
        <p><label>Sp. Attack: <input name="speAtt" required value="<?= old('speAtt') ?>"></label></p>
        <p><label>Sp. Defense: <input name="speDef" required value="<?= old('speDef') ?>"></label></p>
        <p><label>Speed: <input name="speed" required value="<?= old('speed') ?>"></label></p>

        <h2>Details</h2>
        <p><label>Catch rate: <input name="catchRate" required value="<?= old('catchRate') ?>"></label></p>
        <p><label>Weight (lbs): <input name="weight" required value="<?= old('weight') ?>"></label></p>
        <p>
            <label>Height (feet): <input name="heightFeet" required value="<?= old('heightFeet') ?>"></label>
            <label>Height (inches): <input name="heightInch" required value="<?= old('heightInch') ?>"></label>
        </p>
        <p><label>Experience growth:
            <select name="expGrowth" required>
                <option value="">-- Pick one --</option>
                <?php foreach ($expGrowthChoices as $c): ?>
                    <option value="<?= $c ?>" <?= selected('expGrowth', $c) ?>><?= $c ?></option>
                <?php endforeach; ?>
            </select>
        </label></p>
        <p><label>Egg cycles: <input name="eggCycle" required value="<?= old('eggCycle') ?>"></label></p>
        <p>
            <label>EV stat:
                <select name="evStat" required>
                    <option value="">-- Pick one --</option>
                    <?php foreach ($evStatChoices as $c): ?>
                        <option value="<?= $c ?>" <?= selected('evStat', $c) ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>EV increase (0-3): <input name="evIncrease" required value="<?= old('evIncrease') ?>"></label>
        </p>

        <h2>Types</h2>
        <p><label>Type 1:
            <select name="type1" required>
                <option value="">-- Pick one --</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= $t['TypeId'] ?>" <?= selected('type1', $t['TypeId']) ?>>
                        <?= htmlspecialchars($t['TypeName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label></p>
        <p><label>Type 2 (optional):
            <select name="type2">
                <option value="">-- None --</option>
                <?php foreach ($types as $t): ?>
                    <option value="<?= $t['TypeId'] ?>" <?= selected('type2', $t['TypeId']) ?>>
                        <?= htmlspecialchars($t['TypeName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label></p>

        <h2>Egg Groups</h2>
        <p><label>Egg group 1:
            <select name="egg1" required>
                <option value="">-- Pick one --</option>
                <?php foreach ($eggGroups as $g): ?>
                    <option value="<?= $g['EggGroupID'] ?>" <?= selected('egg1', $g['EggGroupID']) ?>>
                        <?= htmlspecialchars($g['GroupName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label></p>
        <p><label>Egg group 2 (optional):
            <select name="egg2">
                <option value="">-- None --</option>
                <?php foreach ($eggGroups as $g): ?>
                    <option value="<?= $g['EggGroupID'] ?>" <?= selected('egg2', $g['EggGroupID']) ?>>
                        <?= htmlspecialchars($g['GroupName']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label></p>

       <h2>Abilities</h2>
        <p>Pick 1 to 3. Type in the box to find one.</p>
        <p><input type="search" id="abilitySearch" placeholder="Search abilities..." autocomplete="off"></p>
        <div id="abilityList" style="max-height:200px; overflow-y:auto; border:1px solid #999; padding:6px; width:300px;">
            <?php
            $picked = $_POST['abilities'] ?? [];
            foreach ($abilities as $a): ?>
                <label class="abilityItem" style="display:block;">
                    <input type="checkbox" name="abilities[]" value="<?= $a['AbilityID'] ?>"
                        <?= in_array($a['AbilityID'], $picked) ? 'checked' : '' ?>>
                    <?= htmlspecialchars($a['AbilityName']) ?>
                </label>
            <?php endforeach; ?>
        </div>
        <p id="abilityCount"></p>

        <button name="submit_form">Add Pokemon</button>
    </form>

    <p><a href="read.php">Back to list</a></p>

    <script>
        const search = document.getElementById('abilitySearch');
        const items = document.querySelectorAll('.abilityItem');
        const countText = document.getElementById('abilityCount');

        // Hide abilities that don't match what was typed
        search.addEventListener('input', () => {
            const term = search.value.toLowerCase();
            items.forEach(item => {
                const match = item.textContent.toLowerCase().includes(term);
                item.style.display = match ? 'block' : 'none';
            });
        });

        // Show how many are picked, and stop at 3
        function updateCount() {
            const checked = document.querySelectorAll('.abilityItem input:checked');
            countText.textContent = 'Selected: ' + checked.length + ' of 3';
            document.querySelectorAll('.abilityItem input').forEach(box => {
                box.disabled = checked.length >= 3 && !box.checked;
            });
        }
        items.forEach(item => item.addEventListener('change', updateCount));
        updateCount();

        // Pressing Enter in the search box should not submit the form
        search.addEventListener('keydown', e => {
            if (e.key === 'Enter') e.preventDefault();
        });
    </script>
</body>
</html>
