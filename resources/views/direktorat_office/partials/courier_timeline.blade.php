<div class="rounded-md border border-[#E2E8F0] bg-white p-5">
    <div class="mb-4 flex items-center justify-between border-b border-[#E2E8F0] pb-3">
        <div>
            <h2 class="text-sm font-semibold text-[#1E293B]">{{ $heading ?? 'Riwayat Perjalanan Surat' }}</h2>
            <p class="text-[11px] text-[#64748B]">Pembaruan status dari pengajuan hingga terbit</p>
        </div>
        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-semibold text-[#64748B]">
            {{ $letter->logs->count() }} log
        </span>
    </div>

    @if($letter->logs->isEmpty())
        <div class="py-6 text-center text-xs text-[#64748B]">
            Belum ada riwayat perjalanan surat.
        </div>
    @else
        <div class="space-y-0">
            @foreach($letter->logs as $log)
                @php
                    $isLatest = $loop->first;
                    $isRevision = $log->to_stage === 'revisi' || $log->action === 'request_revision';
                    $dotClass = $isLatest
                        ? ($isRevision ? 'bg-rose-500 ring-4 ring-rose-50' : 'bg-[#147D75] ring-4 ring-teal-50')
                        : 'bg-slate-300';
                    $titleColor = $isLatest
                        ? ($isRevision ? 'text-rose-700 font-semibold' : 'text-[#147D75] font-semibold')
                        : 'text-[#1E293B] font-medium';
                @endphp
                <div class="relative flex gap-3 pb-5 last:pb-0">
                    {{-- Left Timestamp Column --}}
                    <div class="w-16 shrink-0 pt-0.5 text-right text-[10px] leading-tight text-[#64748B]">
                        <div class="font-medium text-[#1E293B]">{{ $log->created_at->format('d M') }}</div>
                        <div>{{ $log->created_at->format('H:i') }} WIB</div>
                    </div>

                    {{-- Vertical Line + Dot --}}
                    <div class="relative flex flex-col items-center">
                        <span class="z-10 mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ $dotClass }}"></span>
                        @if(!$loop->last)
                            <span class="mt-1 h-full w-0.5 bg-[#E2E8F0]"></span>
                        @endif
                    </div>

                    {{-- Right Checkpoint Content --}}
                    <div class="min-w-0 flex-1 pb-1 text-xs">
                        <div class="{{ $titleColor }}">{{ $log->courierTitle() }}</div>

                        <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px] text-[#64748B]">
                            @if($log->to_stage)
                                <span class="inline-flex items-center gap-1 rounded bg-slate-100 px-1.5 py-0.5 font-semibold uppercase text-[#172B4D]">
                                    @if($log->from_stage)
                                        <span>{{ $log->from_stage }}</span>
                                        <span class="text-slate-400">&rarr;</span>
                                    @endif
                                    <span>{{ $log->to_stage }}</span>
                                </span>
                            @endif
                            <span>oleh <strong class="font-medium text-[#1E293B]">{{ $log->user?->name ?? 'Sistem' }}</strong></span>
                        </div>

                        @if($log->note)
                            <p class="mt-1.5 rounded border border-[#E2E8F0] bg-slate-50/80 px-2.5 py-1.5 text-[11px] leading-relaxed text-[#475569]">
                                {{ $log->note }}
                            </p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
