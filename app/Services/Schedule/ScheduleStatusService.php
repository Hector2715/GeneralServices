<?php

namespace App\Services\Schedule;

use App\Models\SystemSetting;
use Carbon\Carbon;

class ScheduleStatusService
{
    public function getStatus(?string $scheduleText = null): array
    {
        $rawSchedule = $scheduleText ?? SystemSetting::getValue(
            'business_schedule',
            'Lun-Sáb: 8:00 AM - 12:00 PM | 2:00 PM - 5:00 PM'
        );

        $now = Carbon::now('America/Caracas');
        $dayOfWeek = (int) $now->dayOfWeek; // 0 = Domingo, 1 = Lunes ... 6 = Sábado

        $isWorkingDay = $dayOfWeek >= 1 && $dayOfWeek <= 6;

        $normalized = mb_strtolower($rawSchedule);
        if (str_contains($normalized, 'lun-vie') || str_contains($normalized, 'lunes a viernes')) {
            $isWorkingDay = $dayOfWeek >= 1 && $dayOfWeek <= 5;
        } elseif (str_contains($normalized, 'lun-dom') || str_contains($normalized, 'lunes a domingo')) {
            $isWorkingDay = true;
        }

        // Normaliza a.m. / p.m. / a. m. / p. m. a AM / PM
        $cleanSchedule = preg_replace('/\b([ap])\.\s*m\.?/i', '$1M', $rawSchedule);

        preg_match_all(
            '/(\d{1,2}(?::\d{2})?\s*(?:AM|PM)?)\s*[-–—]\s*(\d{1,2}(?::\d{2})?\s*(?:AM|PM)?)/i',
            $cleanSchedule,
            $matches,
            PREG_SET_ORDER
        );

        $isWithinHours = false;

        if ($isWorkingDay && ! empty($matches)) {
            $currentMinutes = ($now->hour * 60) + $now->minute;

            foreach ($matches as $pair) {
                $startMin = $this->parseTimeToMinutes($pair[1]);
                $endMin = $this->parseTimeToMinutes($pair[2]);

                if ($startMin !== null && $endMin !== null) {
                    if ($currentMinutes >= $startMin && $currentMinutes <= $endMin) {
                        $isWithinHours = true;
                        break;
                    }
                }
            }
        }

        $isWorkingNow = $isWorkingDay && $isWithinHours;

        return [
            'is_working' => $isWorkingNow,
            'label' => $isWorkingNow ? 'Laborando' : 'Fuera de Servicio',
            'schedule_text' => $rawSchedule,
            'local_time' => $now->format('h:i A'),
        ];
    }

    private function parseTimeToMinutes(string $timeStr): ?int
    {
        $clean = strtoupper(trim($timeStr));
        $clean = preg_replace('/\s+/', '', $clean); // Ej: "8:00AM", "12:00PM", "14:00", "8AM"

        if (preg_match('/^(\d{1,2}):(\d{2})(AM|PM)?$/', $clean, $m)) {
            $hour = (int) $m[1];
            $minute = (int) $m[2];
            $ampm = $m[3] ?? null;

            if ($ampm === 'PM' && $hour < 12) {
                $hour += 12;
            } elseif ($ampm === 'AM' && $hour === 12) {
                $hour = 0;
            }

            return ($hour * 60) + $minute;
        }

        if (preg_match('/^(\d{1,2})(AM|PM)?$/', $clean, $m)) {
            $hour = (int) $m[1];
            $ampm = $m[2] ?? null;

            if ($ampm === 'PM' && $hour < 12) {
                $hour += 12;
            } elseif ($ampm === 'AM' && $hour === 12) {
                $hour = 0;
            }

            return $hour * 60;
        }

        return null;
    }
}