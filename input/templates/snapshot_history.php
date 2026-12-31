<?php
use Jacq\Services\SnapshotHistory;

$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$renderValue = static fn($value) => $value === null ? '<span title="NULL">&mdash;</span>' : $escape($value);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?php echo $escape($historyTitle); ?></title>
  <link rel="stylesheet" href="css/screen.css">
  <style>
    td.changed-field { background-color: #fff3a6; font-weight: bold; }
    .history-table { overflow-x: auto; }
  </style>
</head>
<body>
<h2><?php echo $escape($historyTitle); ?> for ID <?php echo $historyId; ?></h2>
<p>Each log entry shows the stored state after the recorded action. Highlighting compares values with the previous displayed state.</p>
<p>The current state has no independently recorded user or timestamp. Fields absent from the log are not shown.</p>
<?php if ($history === null): ?>
<p>Unable to load the history. Please check the server log.</p>
<?php else: ?>
<?php if ($history['eventCount'] === 0): ?><p>No history entries found.</p><?php endif; ?>
<?php if (!$history['currentExists']): ?><p>The record is no longer present in the current data.</p><?php endif; ?>
<div class="history-table">
<table class="out" cellspacing="0">
<tr class="out"><th class="out">User</th><th class="out">Timestamp</th><th class="out">State</th>
<?php foreach ($history['fields'] as $field): ?><th class="out"><?php echo $escape($field); ?></th><?php endforeach; ?>
</tr>
<?php foreach ($history['rows'] as $row): ?>
<tr class="out"><td class="out"><?php echo $escape(SnapshotHistory::userLabel($row['user'], $showNames, intval($_SESSION['uid']))); ?></td><td class="out"><?php echo $escape($row['timestamp']); ?></td><td class="out"><?php echo $escape($row['state']); ?></td>
<?php foreach ($history['fields'] as $field): ?>
<td class="out<?php echo isset($row['changed'][$field]) ? ' changed-field' : ''; ?>"><?php echo $renderValue($row['values'][$field] ?? null); ?></td>
<?php endforeach; ?>
</tr>
<?php endforeach; ?>
</table>
</div>
<?php endif; ?>
</body>
</html>
