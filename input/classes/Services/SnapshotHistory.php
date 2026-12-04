<?php

namespace Jacq\Services;

use InvalidArgumentException;
use Jacq\DbAccess;

/** Read the post-save snapshots used by the collector and series histories. */
class SnapshotHistory
{
    private const TYPES = array(
        'collector' => array('title' => 'Collector history', 'logTable' => 'log_collector',
            'logId' => 'log_SammlerID', 'id' => 'SammlerID', 'currentTable' => 'tbl_collector'),
        'series' => array('title' => 'Series history', 'logTable' => 'log_specimens_series',
            'logId' => 'log_seriesID', 'id' => 'seriesID', 'currentTable' => 'tbl_specimens_series'),
    );

    public static function load(string $type, int $id): array
    {
        if (!isset(self::TYPES[$type]) || $id <= 0) {
            throw new InvalidArgumentException('Invalid history type or ID.');
        }
        $config = self::TYPES[$type];
        $db = DbAccess::ConnectTo('INPUT');
        $columns = $db->query('SHOW COLUMNS FROM herbarinput_log.`' . $config['logTable'] . '`');
        $fields = array();
        while ($column = $columns->fetch_assoc()) {
            if (!in_array($column['Field'], array($config['logId'], $config['id'], 'userID', 'updated', 'timestamp'), true)) {
                $fields[] = $column['Field'];
            }
        }

        $events = $db->query('SELECT log.*, users.firstname, users.surname FROM herbarinput_log.`' . $config['logTable'] . '` log
                            LEFT JOIN herbarinput_log.tbl_herbardb_users users ON log.userID = users.userID
                            WHERE log.`' . $config['id'] . '` = ' . $id . '
                            ORDER BY log.`timestamp`, log.`' . $config['logId'] . '`');
        $currentResult = $db->query('SELECT * FROM `' . $config['currentTable'] . '` WHERE `' . $config['id'] . '` = ' . $id);
        $current = $currentResult->fetch_assoc();
        $rows = array();
        $previous = null;
        while ($event = $events->fetch_assoc()) {
            $updated = (string)$event['updated'];
            $rows[] = array(
                'state' => $updated === '0' ? 'Created' : ($updated === '1' ? 'Updated' : 'Logged'),
                'user' => $event,
                'timestamp' => $event['timestamp'],
                'values' => $event,
                'changed' => self::changedFields($fields, $previous, $event),
            );
            $previous = $event;
        }
        $eventCount = count($rows);
        if ($current) {
            $rows[] = array('state' => 'Current state', 'user' => null, 'timestamp' => '', 'values' => $current,
                'changed' => self::changedFields($fields, $previous, $current));
        }

        return array('title' => $config['title'], 'fields' => $fields, 'rows' => $rows,
            'eventCount' => $eventCount, 'currentExists' => $current !== null);
    }

    private static function changedFields(array $fields, ?array $previous, array $current): array
    {
        $changed = array();
        if ($previous !== null) {
            foreach ($fields as $field) {
                if (($current[$field] ?? null) !== ($previous[$field] ?? null)) {
                    $changed[$field] = true;
                }
            }
        }
        return $changed;
    }

    public static function userLabel(?array $row, bool $showNames, int $currentUserId): string
    {
        if ($row === null) {
            return '';
        }
        $id = (string)($row['userID'] ?? '');
        if (!$showNames && $id !== (string)$currentUserId) {
            return $id;
        }
        $name = trim(($row['firstname'] ?? '') . ' ' . ($row['surname'] ?? ''));
        return $name !== '' ? $name : $id;
    }
}
