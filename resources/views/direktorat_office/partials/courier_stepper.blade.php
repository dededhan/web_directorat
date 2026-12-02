@php
    $steps = $letter->courierSteps();
    $stageRank = [
        'request' => 1,
        'review' => 2,
        'revisi' => 3,
        'approve' => 4,
        'print' => 5,
    ];
    $currentRank = $stageRank[$letter->stage] ?? 1;
    $progressPercent = match ($currentRank) {
        1 => 0,
        2 => 25,
        3 => 50,
        4 => 75,
        5 => 100,
        default => 0,
    };
    $trackColor = $letter->stage === 'revisi' ? 'bg-rose-500' : 'bg-[#147D75]';
@endphp

<div class="rounded-md border border-[#E2E8F0] bg-white p-4 sm:p-5">
    <div class="relative">
        {{-- Horizontal progress track behind circles (desktop/tablet) --}}
        <div class="pointer-events-none absolute left-[10%] right-[10%] top-5 hidden h-1 rounded-full bg-slate-100 sm:block">
            <div class="h-full rounded-full transition-all duration-300 {{ $trackColor }}"
                 style="width: {{ $progressPercent }}%"></div>
        </div>

        <div class="relative z-10 grid grid-cols-2 gap-4 sm:grid-cols-5 sm:gap-2">
            @foreach($steps as $st)
                @php
                    $circleClass = match ($st['state']) {
                        'done' => 'border-[#147D75] bg-[#147D75] text-white',
                        'current' => 'border-[#147D75] bg-white text-[#147D75] ring-4 ring-teal-50',
                        'revisi' => 'border-rose-500 bg-rose-500 text-white ring-4 ring-rose-50',
                        'skipped' => 'border-slate-200 bg-slate-50 text-slate-400 border-dashed',
                        default => 'border-[#E2E8F0] bg-white text-slate-400',
                    };
                    $titleClass = match ($st['state']) {
                        'current' => 'font-semibold text-[#172B4D]',
                        'done' => 'font-semibold text-[#1E293B]',
                        'revisi' => 'font-semibold text-rose-700',
                        'skipped' => 'font-medium text-slate-400 line-through',
                        default => 'font-medium text-[#64748B]',
                    };
                @endphp
                <div class="flex flex-col items-center text-center">
                    <div class="flex h-10 w-10 items-center justify-center rounded-full border-2 transition {{ $circleClass }}">
                        <i data-lucide="{{ $st['icon'] }}" class="h-4 w-4"></i>
                    </div>
                    <div class="mt-2 text-xs {{ $titleClass }}">{{ $st['step'] }}. {{ $st['label'] }}</div>
                    <div class="text-[10px] text-[#64748B]">
                        @if($st['state'] === 'skipped')
                            Tidak perlu revisi
                        @elseif($st['state'] === 'revisi')
                            Butuh perbaikan
                        @else
                            {{ $st['sublabel'] }}
                        @endif
                    </div>
                    @if($st['time'])
                        <div class="mt-0.5 text-[10px] font-medium text-[#147D75]">
                            {{ $st['time']->format('d M Y, H:i') }}
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    @if($letter->stage === 'revisi' && $letter->catatan_reviewer)
        <div class="mt-4 flex items-start gap-2.5 rounded-md border border-rose-200 bg-rose-50/70 px-3.5 py-2.5 text-xs text-rose-800">
            <i data-lucide="alert-triangle" class="mt-0.5 h-4 w-4 shrink-0 text-rose-600"></i>
            <div>
                <div class="font-semibold">Catatan Revisi dari Reviewer:</div>
                <p class="mt-0.5 text-rose-700">{{ $letter->catatan_reviewer }}</p>
            </div>
        </div>
    @endif
</div>
