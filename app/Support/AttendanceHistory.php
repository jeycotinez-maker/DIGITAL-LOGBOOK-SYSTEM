<?php

namespace App\Support;

use Illuminate\Support\Collection;

final class AttendanceHistory
{
    public static function pairOrphanedLogOuts(Collection $records): Collection
    {
        $pairedLogOutIds = [];

        foreach ($records as $record) {
            if (!$record->time_in || $record->time_out) {
                continue;
            }

            $date = $record->date?->format('Y-m-d');
            $logOut = $records->first(function ($candidate) use ($record, $date, $pairedLogOutIds) {
                $candidateDate = $candidate->date?->format('Y-m-d');

                return $candidate->time_in === null
                    && $candidate->time_out
                    && $candidateDate === $date
                    && $candidate->time_out <= $record->time_in
                    && !in_array($candidate->getKey(), $pairedLogOutIds, true);
            });

            if ($logOut) {
                $record->setAttribute('display_time_out', $logOut->time_out);
                $pairedLogOutIds[] = $logOut->getKey();
            }
        }

        return $records
            ->reject(fn ($record) => in_array($record->getKey(), $pairedLogOutIds, true))
            ->values();
    }

    public static function daily(Collection $records, bool $includeStudent = false): Collection
    {
        return collect($records)
            ->groupBy(function ($record) use ($includeStudent) {
                $date = $record->date?->format('Y-m-d')
                    ?? ($record->time_in ?? $record->time_out)?->toDateString()
                    ?? 'unknown';

                return ($includeStudent ? $record->student_id.'|' : '').$date;
            })
            ->map(function (Collection $dayRecords) use ($includeStudent) {
                $first = $dayRecords->first();
                $timeIns = $dayRecords->pluck('time_in')->filter()
                    ->sort(fn ($left, $right) => $left <=> $right)
                    ->values();
                $timeOuts = $dayRecords->pluck('time_out')->filter()
                    ->sort(fn ($left, $right) => $left <=> $right)
                    ->values();
                $events = [];

                foreach ($dayRecords as $record) {
                    if ($record->time_in) {
                        $events[] = ['time' => $record->time_in, 'action' => 'inside', 'id' => $record->id];
                    }
                    if ($record->time_out) {
                        $events[] = ['time' => $record->time_out, 'action' => 'outside', 'id' => $record->id];
                    }
                }

                usort($events, function ($left, $right) {
                    $timeOrder = $left['time'] <=> $right['time'];
                    if ($timeOrder !== 0) {
                        return $timeOrder;
                    }

                    $idOrder = $left['id'] <=> $right['id'];
                    if ($idOrder !== 0) {
                        return $idOrder;
                    }

                    return $left['action'] === 'inside' ? -1 : 1;
                });

                $latestEvent = $events ? $events[count($events) - 1] : null;
                $lastAction = $latestEvent['action'] ?? null;
                $status = $lastAction === 'inside'
                    ? 'inside'
                    : ($timeIns->isNotEmpty() ? 'complete' : 'outside');

                return (object) [
                    'date' => $first->date,
                    'student_id' => $first->student_id,
                    'student' => $includeStudent ? $first->student : null,
                    'time_ins' => $timeIns,
                    'time_outs' => $timeOuts,
                    'status' => $status,
                    'latest_event' => $latestEvent['time'] ?? null,
                ];
            })
            ->sortByDesc('latest_event')
            ->values();
    }
}
