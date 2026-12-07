@props([
    'remainingSeconds' => 1800,
])
<div class="quiz-timer-box" data-quiz-timer data-remaining-seconds="{{ max(0, (int) $remainingSeconds) }}">
    <div class="flex items-center gap-2">
        <i data-lucide="timer" class="btn__icon"></i>
        <span class="text-small font-semibold">Sisa Waktu Ujian</span>
    </div>
    <span class="quiz-timer-box__time" data-timer-display>00:00</span>
</div>

