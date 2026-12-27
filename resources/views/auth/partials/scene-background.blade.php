<div class="login-bg-scene-layer" aria-hidden="true">
    <img class="login-bg-photo" src="{{ asset('images/blossom-login-video-poster.jpg') }}?v={{ file_exists(public_path('images/blossom-login-video-poster.jpg')) ? filemtime(public_path('images/blossom-login-video-poster.jpg')) : '1' }}" alt="" decoding="async">
    <div class="login-bg-scrim"></div>
    <div class="login-petals-layer">
        @for ($i = 1; $i <= 8; $i++)
            <span class="login-petal is-p{{ $i }}">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 2C14.8 4.4 18.2 7.5 18.2 12.2C18.2 16.5 15.3 20.5 12 22C8.7 20.5 5.8 16.5 5.8 12.2C5.8 7.5 9.2 4.4 12 2Z" fill="url(#petalGrad{{ $i }})" opacity="0.88"/>
                    <defs>
                        <linearGradient id="petalGrad{{ $i }}" x1="6" y1="2" x2="18" y2="22" gradientUnits="userSpaceOnUse">
                            <stop stop-color="#ffd9e8"/>
                            <stop offset="1" stop-color="#f28db8"/>
                        </linearGradient>
                    </defs>
                </svg>
            </span>
        @endfor
    </div>
</div>
