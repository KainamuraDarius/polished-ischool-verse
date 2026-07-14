<?php

declare(strict_types=1);

namespace ISchoolNotes\Support;

use DateTimeImmutable;
use InvalidArgumentException;
use ISchoolNotes\Core\Request;

final class SchoolTime
{
    public static function fromRequest(Request $request, string $prefix, bool $required = false): ?string
    {
        $date = trim((string) $request->input($prefix . '_date', ''));
        $hourValue = trim((string) $request->input($prefix . '_hour', ''));
        $minuteValue = trim((string) $request->input($prefix . '_minute', '0'));
        $period = strtoupper(trim((string) $request->input($prefix . '_period', 'PM')));

        if ($date === '' && $hourValue === '') {
            if ($required) {
                throw new InvalidArgumentException('Set a valid date and time.');
            }

            return null;
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            throw new InvalidArgumentException('Set a valid date.');
        }

        if (! ctype_digit($hourValue)) {
            throw new InvalidArgumentException('Set a valid hour from 1 to 12.');
        }

        $hour = (int) $hourValue;
        $minute = ctype_digit($minuteValue) ? (int) $minuteValue : -1;

        if ($hour < 1 || $hour > 12) {
            throw new InvalidArgumentException('Set the hour from 1 to 12.');
        }

        if ($minute < 0 || $minute > 59) {
            throw new InvalidArgumentException('Set the minutes from 00 to 59.');
        }

        if (! in_array($period, ['AM', 'PM'], true)) {
            $period = 'PM';
        }

        $hour24 = $hour % 12;
        if ($period === 'PM') {
            $hour24 += 12;
        }

        $value = sprintf('%s %02d:%02d', $date, $hour24, $minute);
        $dateTime = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $value);
        $errors = DateTimeImmutable::getLastErrors();

        if (! $dateTime || (is_array($errors) && (($errors['warning_count'] ?? 0) > 0 || ($errors['error_count'] ?? 0) > 0))) {
            throw new InvalidArgumentException('Set a valid date and time.');
        }

        return $dateTime->format('Y-m-d H:i:s');
    }

    public static function parts(mixed $value, string $defaultPeriod = 'PM'): array
    {
        $timestamp = is_string($value) && trim($value) !== '' ? strtotime($value) : false;

        if ($timestamp === false) {
            return [
                'date' => '',
                'hour' => '',
                'minute' => '00',
                'period' => strtoupper($defaultPeriod) === 'AM' ? 'AM' : 'PM',
            ];
        }

        $hour24 = (int) date('G', $timestamp);
        $hour12 = $hour24 % 12;

        return [
            'date' => date('Y-m-d', $timestamp),
            'hour' => (string) ($hour12 === 0 ? 12 : $hour12),
            'minute' => date('i', $timestamp),
            'period' => $hour24 >= 12 ? 'PM' : 'AM',
        ];
    }
}
