<?php
require_once 'config.php';
$errors = [];
$record = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($id !== false && $id !== null && $id > 0) {
        $check = $pdo->prepare('SELECT id FROM services WHERE id = :id');
        $check->execute([':id' => $id]);
        if ($check->fetch() !== false) {
            $service_name = trim((string)($_POST['service_name'] ?? ''));
            $category = trim((string)($_POST['category'] ?? ''));
            $fee = trim((string)($_POST['fee'] ?? ''));
            $available_slots = trim((string)($_POST['available_slots'] ?? ''));

            if ($service_name === '') { $errors[] = 'Service name is required.'; }
            elseif (mb_strlen($service_name) > 100) { $errors[] = 'Service name must not exceed 100 characters.'; }
            if ($category === '') { $errors[] = 'Category is required.'; }
            elseif (mb_strlen($category) > 50) { $errors[] = 'Category must not exceed 50 characters.'; }
            if ($fee === '' || !preg_match('/^\d+(\.\d{1,2})?$/', $fee)) {
                $errors[] = 'Fee must be 0 or greater with at most 2 decimal places.';
            }
            if ($available_slots === '' || !preg_match('/^\d+$/', $available_slots)) {
                $errors[] = 'Available slots must be a whole number of 0 or greater.';
            }

            $record = ['id' => $id, 'service_name' => $service_name, 'category' => $category, 'fee' => $fee, 'available_slots' => $available_slots];
            if (empty($errors)) {
                $update = $pdo->prepare('UPDATE services SET service_name = :service_name, category = :category, fee = :fee, available_slots = :available_slots WHERE id = :id');
                $update->execute([
                    ':service_name' => $service_name,
                    ':category' => $category,
                    ':fee' => number_format((float)$fee, 2, '.', ''),
                    ':available_slots' => (int)$available_slots,
                    ':id' => $id,
                ]);
                header('Location: index.php');
                exit;
            }
        }
    }
} else {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id !== false && $id !== null && $id > 0) {
        $stmt = $pdo->prepare('SELECT id, service_name, category, fee, available_slots FROM services WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $found = $stmt->fetch();
        if ($found !== false) { $record = $found; }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Service</title>
    <link rel="icon" type="image/svg+xml" href="../../assets/images/amerilFavicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow+Condensed:wght@700;800&family=Figtree:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <style>
        /* Courtside Sky Blueprint Theme (Embedded for strict 8-file layout) */
        :root {
            --skyCanvas: #E8F4FE;
            --iceSurface: #F7FBFF;
            --frostTint: #D7ECFD;
            --borderSky: #BCDCF7;
            --midnightDeep: #091A2F;
            --skyPrimary: #0284C7;
            --skyDeep: #0369A1;
            --indigoAccent: #4F46E5;
            --slateNavy: #091A2F;
            --slateMuted: #496686;
            --dangerRed: #B91C1C;
            --dangerSoft: #FEE2E2;
            --okGreen: #0F6B43;
            --okSoft: #DCFCE7;
            --easeSmooth: cubic-bezier(0.4, 0, 0.2, 1);
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            background: var(--skyCanvas);
            color: var(--slateNavy);
            font-family: 'Figtree', system-ui, -apple-system, sans-serif;
            line-height: 1.55;
            -webkit-font-smoothing: antialiased;
        }
        .appShell {
            max-width: 1040px;
            margin: 0 auto;
            padding: 28px 20px 56px;
        }
        .topBar {
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            background: var(--midnightDeep);
            color: #FFFFFF;
            border-bottom: 3px solid #38BDF8;
            padding: 18px 22px;
            margin-bottom: 22px;
        }
        .brandTitle {
            margin: 0;
            font-family: 'Barlow Condensed', system-ui, sans-serif;
            font-size: 1.75rem;
            text-transform: uppercase;
            letter-spacing: 0.02em;
            color: #FFFFFF;
        }
        .dbBadge {
            display: inline-block;
            margin-top: 3px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 0.78rem;
            color: #7DD3FC;
        }
        .actionRow {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }
        .btnPrimary, .btnSecondary, .btnDanger {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 16px;
            border-radius: 4px;
            font-size: 0.9rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
            transition: background-color 150ms var(--easeSmooth), border-color 150ms var(--easeSmooth), transform 120ms var(--easeSmooth);
        }
        .btnPrimary { background: #38BDF8; color: var(--midnightDeep); }
        .btnPrimary:hover { background: #7DD3FC; }
        .topBar .btnSecondary { background: transparent; color: #EDF6FF; border-color: rgba(125, 211, 252, 0.45); }
        .topBar .btnSecondary:hover { background: rgba(56, 189, 248, 0.16); }
        .panelCard .btnPrimary { background: var(--midnightDeep); color: #FFFFFF; }
        .panelCard .btnPrimary:hover { background: var(--indigoAccent); }
        .panelCard .btnSecondary { background: var(--iceSurface); color: var(--slateNavy); border-color: var(--borderSky); }
        .panelCard .btnSecondary:hover { background: var(--frostTint); border-color: var(--skyPrimary); }
        .btnDanger { background: var(--dangerRed); color: #FFFFFF; }
        .btnDanger:hover { background: #991B1B; }
        .btnPrimary:active, .btnSecondary:active, .btnDanger:active { transform: scale(0.97); }
        a:focus-visible, button:focus-visible, input:focus-visible, select:focus-visible {
            outline: 3px solid #38BDF8;
            outline-offset: 2px;
        }
        .panelCard {
            background: var(--iceSurface);
            border: 1px solid var(--borderSky);
            border-left: 4px solid var(--skyPrimary);
            padding: 24px;
        }
        .tableWrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.92rem;
            font-variant-numeric: tabular-nums;
        }
        th, td {
            text-align: left;
            padding: 12px 14px;
            border-bottom: 1px solid var(--borderSky);
        }
        thead th {
            background: var(--frostTint);
            color: var(--slateNavy);
            font-weight: 700;
            font-size: 0.85rem;
        }
        tbody tr:hover { background: #FFFFFF; }
        .rowLinks { display: flex; flex-wrap: wrap; gap: 8px; }
        .rowLink {
            color: var(--skyDeep);
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            padding: 4px 8px;
            border-radius: 4px;
            background: var(--frostTint);
        }
        .rowLink:hover { background: var(--midnightDeep); color: #FFFFFF; }
        .rowLinkDelete { color: var(--dangerRed); background: var(--dangerSoft); }
        .rowLinkDelete:hover { background: #FECACA; color: #991B1B; }
        .statusTag {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .statusActive { background: var(--okSoft); color: var(--okGreen); }
        .statusMuted { background: var(--frostTint); color: var(--slateMuted); }
        .formGrid { display: grid; gap: 16px; max-width: 620px; }
        .fieldGroup label {
            display: block;
            font-weight: 600;
            font-size: 0.9rem;
            margin-bottom: 6px;
            color: var(--slateNavy);
        }
        .fieldGroup input, .fieldGroup select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--borderSky);
            border-radius: 4px;
            font: inherit;
            color: var(--slateNavy);
            background: #FFFFFF;
        }
        .fieldHint { margin: 5px 0 0; font-size: 0.82rem; color: var(--slateMuted); }
        .errorBox {
            background: var(--dangerSoft);
            border: 1px solid #FCA5A5;
            color: var(--dangerRed);
            padding: 14px 18px;
            margin-bottom: 18px;
        }
        .errorBox ul { margin: 6px 0 0; padding-left: 20px; }
        .detailList {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 14px;
            margin: 0 0 22px;
        }
        .detailItem {
            background: var(--skyCanvas);
            border: 1px solid var(--borderSky);
            padding: 12px 14px;
        }
        .detailLabel { display: block; font-size: 0.8rem; color: var(--slateMuted); margin-bottom: 4px; }
        .detailValue { font-weight: 600; color: var(--slateNavy); word-break: break-word; }
        .emptyState { margin: 8px 0; color: var(--slateMuted); font-weight: 500; }
        .confirmNotice {
            background: var(--dangerSoft);
            border: 1px solid #FCA5A5;
            color: var(--dangerRed);
            padding: 14px 16px;
            margin-bottom: 18px;
        }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { transition: none !important; animation: none !important; }
        }
    </style>
</head>
<body>
    <main class="appShell">
        <header class="topBar">
            <div>
                <h1 class="brandTitle">Edit Service Record</h1>
                <span class="dbBadge">service_db.services</span>
            </div>
            <div class="actionRow">
                <a class="btnSecondary" href="index.php">Back to List</a>
            </div>
        </header>
        <section class="panelCard">
            <?php if ($record === null): ?>
                <p class="emptyState">Record not found.</p><a class="btnSecondary" href="index.php">Back to List</a>
            <?php else: ?>
                <?php if (!empty($errors)): ?>
                    <div class="errorBox" role="alert"><strong>Please fix the following:</strong><ul><?php foreach ($errors as $error): ?><li><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" action="edit.php" class="formGrid" novalidate>
                    <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)$record['id'], ENT_QUOTES, 'UTF-8'); ?>">
                    <div class="fieldGroup"><label for="service_name">Service Name</label><input type="text" id="service_name" name="service_name" maxlength="100" required value="<?php echo htmlspecialchars((string)$record['service_name'], ENT_QUOTES, 'UTF-8'); ?>"></div>
                    <div class="fieldGroup"><label for="category">Category</label><input type="text" id="category" name="category" maxlength="50" required value="<?php echo htmlspecialchars((string)$record['category'], ENT_QUOTES, 'UTF-8'); ?>"></div>
                    <div class="fieldGroup"><label for="fee">Fee</label><input type="number" id="fee" name="fee" min="0" step="0.01" required value="<?php echo htmlspecialchars((string)$record['fee'], ENT_QUOTES, 'UTF-8'); ?>"><p class="fieldHint">0 or higher with up to 2 decimal places.</p></div>
                    <div class="fieldGroup"><label for="available_slots">Available Slots</label><input type="number" id="available_slots" name="available_slots" min="0" step="1" required value="<?php echo htmlspecialchars((string)$record['available_slots'], ENT_QUOTES, 'UTF-8'); ?>"></div>
                    <div class="actionRow"><button type="submit" class="btnPrimary">Update Service</button><a class="btnSecondary" href="index.php">Cancel</a></div>
                </form>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
