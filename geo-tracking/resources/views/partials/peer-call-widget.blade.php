<section id="{{ $widgetId ?? 'fleet-peer-widget' }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-5 py-3.5">
        <div>
            <div class="flex items-center gap-2">
                <h3 class="text-sm font-bold text-slate-900">{{ $heading ?? 'Fleet Voice & Peer Calling' }}</h3>
                <span data-peer="conn-badge" class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-blue-800">
                    Connecting
                </span>
            </div>
            <p class="mt-0.5 text-[11px] text-slate-500">
                Signed in as <strong data-peer="self-label" class="font-semibold text-slate-700">--</strong> ·
                <span data-peer="online-count">0 online</span>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <label class="flex cursor-pointer items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-semibold text-slate-700">
                <input type="checkbox" data-peer="video-toggle" class="h-3.5 w-3.5 rounded border-slate-300 text-blue-600 focus:ring-blue-600">
                <span>Include Video</span>
            </label>
            <span data-peer="call-timer" class="hidden rounded-md bg-slate-900 px-2 py-1 font-mono text-xs font-bold text-white">00:00</span>
            <button type="button" data-peer="mute-btn" class="hidden cursor-pointer rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-slate-700 transition hover:bg-slate-100">
                Mute Mic
            </button>
            <button type="button" data-peer="end-btn" class="hidden cursor-pointer rounded-lg bg-rose-500 px-3 py-1 text-xs font-semibold text-white transition hover:bg-rose-600">
                End Call
            </button>
        </div>
    </div>

    <div class="space-y-3 p-4">
        <!-- Incoming Call Banner -->
        <div data-peer="incoming-box" class="hidden rounded-xl border border-emerald-300 bg-emerald-50 p-3.5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wide text-emerald-700">Incoming Fleet Call</div>
                    <div class="text-sm font-extrabold text-slate-900" data-peer="incoming-name">--</div>
                    <div class="text-xs text-slate-600" data-peer="incoming-meta">--</div>
                </div>
                <div class="flex items-center gap-2">
                    <button type="button" data-peer="accept-btn" class="cursor-pointer rounded-lg bg-emerald-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-emerald-700">
                        Accept
                    </button>
                    <button type="button" data-peer="reject-btn" class="cursor-pointer rounded-lg bg-rose-500 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-rose-600">
                        Reject
                    </button>
                </div>
            </div>
        </div>

        <!-- Status Line -->
        <div data-peer="status-text" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-medium text-slate-600">
            Initializing peer-calling channel...
        </div>

        <!-- Active Audio/Video Stream Area -->
        <div data-peer="media-wrap" class="hidden grid grid-cols-1 gap-3 sm:grid-cols-2">
            <video data-peer="local-video" autoplay playsinline muted class="hidden aspect-video w-full rounded-lg border border-slate-800 bg-slate-950 object-cover"></video>
            <video data-peer="remote-video" autoplay playsinline class="hidden aspect-video w-full rounded-lg border border-slate-800 bg-slate-950 object-cover"></video>
            <audio data-peer="remote-audio" autoplay class="hidden"></audio>
        </div>

        <!-- Peer Directory -->
        <div class="grid grid-cols-1 gap-3 {{ (($showAdminList ?? true) && ! ($stackDirectories ?? false)) ? 'md:grid-cols-2' : '' }}">
            @if($showAdminList ?? true)
                <div>
                    <div class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">Admin Dispatch</div>
                    <div data-peer="admin-list" class="max-h-40 space-y-1.5 overflow-y-auto">
                        <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-500">Connecting...</div>
                    </div>
                </div>
            @endif
            <div>
                <div class="mb-1.5 text-[11px] font-bold uppercase tracking-wider text-slate-500">Online Fleet Drivers</div>
                <div data-peer="driver-list" class="max-h-40 space-y-1.5 overflow-y-auto">
                    <div class="rounded-lg border border-dashed border-slate-200 bg-slate-50 px-3 py-2 text-xs text-slate-500">Connecting...</div>
                </div>
            </div>
        </div>

        <!-- In-Call WebRTC Text Chat -->
        <div data-peer="chat-wrap" class="hidden rounded-lg border border-slate-200 bg-slate-50 p-3">
            <div class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500">In-Call Peer Chat</div>
            <div data-peer="chat-log" class="mb-2 flex max-h-36 flex-col gap-1.5 overflow-y-auto"></div>
            <div class="flex gap-2">
                <input type="text" data-peer="chat-input" maxlength="500" placeholder="Send quick message to caller..."
                       class="flex-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-900 focus:border-blue-600 focus:outline-none">
                <button type="button" data-peer="chat-send" class="cursor-pointer rounded-lg bg-slate-900 px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-slate-800">
                    Send
                </button>
            </div>
        </div>
    </div>
</section>
