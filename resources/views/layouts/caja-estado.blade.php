@php $abierta = \App\Models\CashSession::open()->exists(); @endphp
<span class="caja-estado {{ $abierta ? 'abierta' : 'cerrada' }}">
    <span class="punto"></span>{{ $abierta ? 'Caja abierta' : 'Caja cerrada' }}
</span>
@once
    @php $pendiente = \App\Models\CashSession::open()->orderByDesc('id')->first(); @endphp
    @if ($pendiente && $pendiente->isStale())
        <div id="aviso-caja" data-url="{{ route('cash.index') }}" role="alert">
            <span class="av-onda"></span>
            <span class="av-onda dos"></span>
            <span class="av-insignia" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2 20h20L12 3zM12 10v4M12 17.5v.01"/></svg>
            </span>
            <a class="av-burbuja" href="{{ route('cash.index') }}">
                <strong>¡Cierra la caja del {{ $pendiente->opened_at->format('d/m') }}!</strong>
                <small>Toca aquí para cerrarla →</small>
            </a>
        </div>
        <style>
            #aviso-caja .av-onda, #aviso-caja .av-insignia, #aviso-caja .av-burbuja { position: fixed; z-index: 40; }
            #aviso-caja .av-onda { pointer-events: none; border: 3px solid #E8503A; animation: av-onda 1.8s ease-out infinite; }
            #aviso-caja .av-onda.dos { animation-delay: .9s; }
            #aviso-caja .av-insignia { pointer-events: none; display: grid; place-items: center; width: 34px; height: 34px; border-radius: 50%; background: #E8503A; color: #fff; border: 3px solid #fff; box-sizing: content-box; box-shadow: 0 6px 16px rgba(232,80,58,.45); animation: av-latido 1.2s ease-in-out infinite; }
            #aviso-caja .av-burbuja { display: grid; gap: 2px; box-sizing: border-box; padding: 12px 16px; border-radius: 18px; border: 2px solid #E8503A; background: #fff; color: #1B2A38; text-decoration: none; box-shadow: 0 14px 34px rgba(232,80,58,.30); animation: av-salir .7s cubic-bezier(.2,1.5,.4,1) .5s both, av-flotar 2.6s ease-in-out 1.3s infinite; }
            #aviso-caja .av-burbuja strong { color: #B8301C; font-size: 1rem; line-height: 1.25; }
            #aviso-caja .av-burbuja small { font-weight: 800; }
            #aviso-caja .av-burbuja::before { content: ''; position: absolute; width: 14px; height: 14px; background: #fff; border: solid #E8503A; transform: rotate(45deg); }
            #aviso-caja .av-burbuja.lado { transform-origin: left center; }
            #aviso-caja .av-burbuja.lado::before { left: -9px; top: calc(50% - 7px); border-width: 0 0 2px 2px; }
            #aviso-caja .av-burbuja.abajo { transform-origin: var(--cola) top; }
            #aviso-caja .av-burbuja.abajo::before { left: calc(var(--cola) - 9px); top: -9px; border-width: 2px 0 0 2px; }
            html.sin-scroll #aviso-caja { display: none; }
            @keyframes av-onda { from { opacity: .9; transform: scale(1); } to { opacity: 0; transform: scale(1.35); } }
            @keyframes av-latido { 50% { transform: scale(1.18); } }
            @keyframes av-salir { from { opacity: 0; transform: scale(.1); } }
            @keyframes av-flotar { 50% { translate: 0 -5px; } }
            @media (prefers-reduced-motion: reduce) { #aviso-caja * { animation: none !important; } }
        </style>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const aviso = document.getElementById('aviso-caja');
                document.body.appendChild(aviso);
                const url = aviso.dataset.url;
                const ondas = aviso.querySelectorAll('.av-onda');
                const insignia = aviso.querySelector('.av-insignia');
                const globo = aviso.querySelector('.av-burbuja');
                const enCaja = location.href.split('?')[0] === url;
                const quieto = matchMedia('(prefers-reduced-motion: reduce)').matches;
                const visible = (e) => e.offsetParent !== null;

                const ubicar = () => {
                    const tarjeta = [...document.querySelectorAll('a[href="' + url + '"]')]
                        .find((a) => ! aviso.contains(a) && a.querySelector('img') && visible(a));
                    const img = tarjeta?.querySelector('img');
                    const base = tarjeta
                        ? (img.parentElement === tarjeta ? img : img.parentElement)
                        : [...document.querySelectorAll('.caja-estado')].find(visible);
                    aviso.hidden = ! base;
                    if (! base) return;

                    const r = base.getBoundingClientRect();
                    const radio = getComputedStyle(base).borderRadius;
                    ondas.forEach((o) => Object.assign(o.style, {
                        left: r.left + 'px', top: r.top + 'px', width: r.width + 'px', height: r.height + 'px',
                        borderRadius: radio, boxSizing: 'border-box',
                    }));
                    insignia.style.left = (r.right - 26) + 'px';
                    insignia.style.top = (r.top - 14) + 'px';

                    if (tarjeta) {
                        tarjeta.style.outline = '3px solid #E8503A';
                        if (! quieto && ! img.dataset.tiembla) {
                            img.dataset.tiembla = '1';
                            img.animate(
                                [0, -12, 10, -8, 6, 0, 0, 0, 0, 0].map((g) => ({ transform: 'rotate(' + g + 'deg)' })),
                                { duration: 2400, iterations: Infinity }
                            );
                        }
                    }

                    globo.hidden = enCaja;
                    globo.style.display = enCaja ? 'none' : '';
                    const libre = tarjeta ? tarjeta.getBoundingClientRect().right - r.right - 26 : 0;
                    const alLado = libre >= 200;
                    const ancho = alLado ? Math.min(libre, 300) : Math.min(260, innerWidth - 24);
                    const izq = alLado
                        ? r.right + 14
                        : Math.max(12, Math.min(r.left + r.width / 2 - ancho / 2, innerWidth - ancho - 12));
                    globo.classList.toggle('lado', alLado);
                    globo.classList.toggle('abajo', ! alLado);
                    globo.style.width = ancho + 'px';
                    globo.style.left = izq + 'px';
                    globo.style.setProperty('--cola', (r.left + r.width / 2 - izq) + 'px');
                    globo.style.top = (alLado ? r.top + r.height / 2 - globo.offsetHeight / 2 : r.bottom + 14) + 'px';
                };

                ubicar();
                addEventListener('load', ubicar);
                setTimeout(ubicar, 700);
                addEventListener('resize', ubicar);
                addEventListener('scroll', ubicar, true);
            });
        </script>
    @endif
@endonce