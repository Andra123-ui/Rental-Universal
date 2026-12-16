<!DOCTYPE html>
<html lang="id">
<?php
helper('report');
$currencyLabel = static fn ($label): bool => preg_match('/(sewa|grand total|nominal|nilai|kas masuk|refund|outstanding|pendapatan|deposit)/i', (string) $label) === 1;
$formatCurrency = static function ($value) use ($currencyLabel): string {
    $text = trim((string) $value);
    if ($text !== '' && preg_match('/^-?\d+(?:[.,]\d+)?$/', $text) === 1) {
        $number = (float) str_replace(',', '.', $text);
        return rpt_rp($number);
    }
    return $text;
};
?>
<head>
    <meta charset="UTF-8">
    <title><?= esc($title) ?></title>
    <style>
        @page { margin: 22px 28px; }
        body { font-family: "DejaVu Sans", sans-serif; font-size: 8px; color: #1f2937; }
        h1 { margin: 0 0 4px; font-size: 18px; color: #111827; }
        .meta { margin-bottom: 12px; color: #4b5563; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        th { background: #e8eef7; color: #334155; border: 1px solid #cbd5e1; padding: 5px 4px; text-align: left; }
        td { border: 1px solid #dbe3ec; padding: 5px 4px; vertical-align: top; overflow-wrap: break-word; }
        tbody tr:nth-child(even) td { background: #f8fafc; }
        .summary td { width: 50%; }
        .summary td:first-child { width: 42%; background: #f8fafc; font-weight: bold; }
        .empty { padding: 12px; border: 1px solid #dbe3ec; color: #64748b; }
            .currency, .right { text-align: right; white-space: nowrap; }
    </style>
</head>
<body>
    <h1><?= esc($title) ?></h1>
    <div class="meta">
        Periode <?= esc(rpt_dt($f['from'], false)) ?> - <?= esc(rpt_dt($f['to'], false)) ?>
        &nbsp;|&nbsp; Cabang: <?= esc($branchName) ?>
    </div>

    <?php if (!$data): ?>
    <div class="empty">Tidak ada data pada periode dan filter yang dipilih.</div>
    <?php elseif ($key === 'summary'): ?>
    <table class="summary">
        <tbody>
        <?php foreach ($data as $row): ?>
            <tr>
                <td><?= esc((string) ($row[0] ?? '')) ?></td>
                <?php
                    $label = (string) ($row[0] ?? '');
                    $value = (string) ($row[1] ?? '');
                    $isCurrency = $currencyLabel($label);
                ?>
                <td class="<?= $isCurrency ? 'currency' : '' ?>"><?= esc($isCurrency ? $formatCurrency($value) : $value) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
    <table>
        <thead>
            <tr>
            <?php foreach ($head as $label): ?>
                <th><?= esc((string) $label) ?></th>
            <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($data as $row): ?>
            <tr>
            <?php foreach ($row as $index => $value): ?>
                <?php
                    $label = (string) ($head[$index] ?? '');
                    $isCurrency = $currencyLabel($label);
                ?>
                <td class="<?= $isCurrency ? 'currency' : '' ?>"><?= esc($isCurrency ? $formatCurrency($value) : (string) $value) ?></td>
            <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</body>
</html>
