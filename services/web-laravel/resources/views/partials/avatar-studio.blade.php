@php
    $studioUser = session('user') ?? [];
    $studioInitials = collect(explode(' ', trim($studioUser['full_name'] ?? 'TG')))
        ->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp

<!-- ====================================================================== -->
<!-- MODAL GLOBAL REUTILIZABLE: Foto desde dispositivo + Avatar físico      -->
<!-- Soporta mode='self' (guarda en perfil propio PATCH /profile) y         -->
<!-- mode='picker' (devuelve dataURI a formularios Admin de alta)          -->
<!-- ====================================================================== -->
<div id="avatar-studio-modal" class="hidden fixed inset-0 z-50 bg-azul-caribe/60 backdrop-blur-xs flex items-center justify-center p-3 sm:p-5 overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="avatar-modal-title">
    <div class="bg-light-surface border border-light-outline-variant rounded-3xl shadow-2xl w-full max-w-2xl max-h-[92vh] overflow-y-auto">
        <div class="sticky top-0 z-10 bg-light-surface/95 backdrop-blur-xs px-5 py-4 border-b border-light-outline-variant flex items-center justify-between gap-3">
            <div>
                <h2 id="avatar-modal-title" class="font-headline text-lg font-extrabold text-azul-caribe">Foto de perfil en TripeaGo</h2>
                <p id="avatar-modal-subtitle" class="text-xs text-light-on-surface-variant">Sube una imagen desde tu dispositivo o arma un avatar según características físicas</p>
            </div>
            <button type="button" id="close-avatar-studio-btn" aria-label="Cerrar"
                    class="w-9 h-9 rounded-full bg-light-surface-ivory hover:bg-aqua-tint text-azul-caribe flex items-center justify-center cursor-pointer shrink-0">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <div class="p-5 space-y-5">
            <!-- Selector de modo (2 pestañas) -->
            <div class="grid grid-cols-2 gap-2 p-1 rounded-2xl bg-light-surface-ivory border border-light-outline-variant">
                <button type="button" data-avatar-tab="upload"
                        class="avatar-tab-btn py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 cursor-pointer transition bg-rojo-cta text-blanco shadow-xs">
                    <span class="material-symbols-outlined text-[18px]">upload_file</span>
                    <span>Subir de mi dispositivo</span>
                </button>
                <button type="button" data-avatar-tab="builder"
                        class="avatar-tab-btn py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 cursor-pointer transition text-azul-caribe hover:bg-aqua-tint">
                    <span class="material-symbols-outlined text-[18px]">face_retouching_natural</span>
                    <span>Avatar por rasgos físicos</span>
                </button>
            </div>

            <!-- Vista previa compartida -->
            <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-2xl bg-gradient-to-r from-aqua-tint via-light-surface-ivory to-amarillo-soft/50 border border-aqua-splash/60">
                <div class="w-24 h-24 rounded-full border-4 border-blanco shadow-md bg-aqua-soft overflow-hidden flex items-center justify-center shrink-0">
                    <img id="avatar-live-preview"
                         src="{{ !empty($studioUser['avatar_url']) ? $studioUser['avatar_url'] : '' }}"
                         alt="Vista previa de avatar"
                         class="w-full h-full object-cover {{ empty($studioUser['avatar_url']) ? 'hidden' : '' }}">
                    <span id="avatar-live-initials" class="font-headline text-3xl font-extrabold text-azul-caribe {{ !empty($studioUser['avatar_url']) ? 'hidden' : '' }}">{{ $studioInitials }}</span>
                </div>
                <div class="text-center sm:text-left flex-1 min-w-0">
                    <p class="font-title font-bold text-sm text-azul-caribe">Vista previa en vivo</p>
                    <p id="avatar-preview-caption" class="text-xs text-light-on-surface-variant mt-0.5">
                        {{ !empty($studioUser['avatar_url']) ? 'Imagen actual de tu perfil.' : 'Sube una foto o selecciona tus rasgos físicos abajo.' }}
                    </p>
                </div>
                <button type="button" id="avatar-randomize-btn"
                        class="hidden inline-flex items-center gap-1 px-3.5 py-2 rounded-full bg-light-surface border border-aqua-splash text-azul-caribe text-xs font-bold hover:bg-aqua-tint cursor-pointer shrink-0">
                    <span class="material-symbols-outlined text-[16px]">casino</span>
                    <span>Sorpréndeme</span>
                </button>
            </div>

            <!-- PANEL 1: Carga de imagen desde el dispositivo -->
            <div id="avatar-panel-upload" class="space-y-3">
                <label for="avatar-file-input" id="avatar-dropzone"
                       class="flex flex-col items-center justify-center gap-2 p-6 rounded-2xl border-2 border-dashed border-aqua-splash bg-aqua-tint/50 hover:bg-aqua-tint cursor-pointer transition text-center">
                    <span class="w-12 h-12 rounded-full bg-light-surface border border-aqua-splash flex items-center justify-center text-rojo-cta">
                        <span class="material-symbols-outlined text-[26px]">add_a_photo</span>
                    </span>
                    <div>
                        <p class="text-sm font-bold text-azul-caribe">Toca aquí para elegir una foto o tómala con tu cámara</p>
                        <p class="text-xs text-light-on-surface-variant mt-0.5">JPG, PNG o WebP • Recorte cuadrado y compresión rápida automática (256×256)</p>
                    </div>
                    <input type="file" id="avatar-file-input" accept="image/png,image/jpeg,image/webp" class="sr-only">
                </label>
                <p id="avatar-upload-error" class="hidden text-xs font-semibold text-error text-center"></p>
            </div>

            <!-- PANEL 2: Selector de avatar del sistema según características físicas -->
            <div id="avatar-panel-builder" class="hidden space-y-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-bold text-azul-caribe uppercase tracking-wide">Sugerencias rápidas del sistema</p>
                        <span class="text-[11px] text-light-on-surface-variant">Elige uno o personalízalo abajo</span>
                    </div>
                    <div id="avatar-presets-grid" class="grid grid-cols-3 sm:grid-cols-6 gap-2.5"></div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-2 border-t border-light-outline-variant">
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Tono de piel</label>
                        <div class="flex flex-wrap gap-2" id="trait-skin"></div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Color de cabello</label>
                        <div class="flex flex-wrap gap-2" id="trait-hair-color"></div>
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <label class="block text-xs font-bold text-azul-caribe">Estilo de cabello</label>
                        <div class="flex flex-wrap gap-1.5" id="trait-hair-style"></div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Expresión facial</label>
                        <div class="flex flex-wrap gap-1.5" id="trait-expression"></div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Barba / Bigote</label>
                        <div class="flex flex-wrap gap-1.5" id="trait-facial-hair"></div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Accesorios</label>
                        <div class="flex flex-wrap gap-1.5" id="trait-accessory"></div>
                    </div>
                    <div class="space-y-1.5">
                        <label class="block text-xs font-bold text-azul-caribe">Estilo y fondo TripeaGo</label>
                        <div class="flex flex-wrap gap-2" id="trait-bg"></div>
                    </div>
                </div>
            </div>

            <!-- Formulario hacia PATCH /profile (modo 'self') o retorno a callback (modo 'picker') -->
            <form id="avatar-save-form" method="POST" action="{{ route('profile.update') }}" class="pt-3 border-t border-light-outline-variant flex flex-wrap items-center justify-between gap-2.5">
                @csrf
                @method('PATCH')
                <input type="hidden" name="avatar_url" id="avatar-url-input" value="{{ $studioUser['avatar_url'] ?? '' }}">

                <button type="button" id="avatar-reset-btn"
                        class="px-4 py-2.5 rounded-full bg-light-surface-ivory border border-light-outline-variant text-light-on-surface-variant hover:text-error hover:border-rojo-gotrip text-xs font-semibold cursor-pointer">
                    Usar solo iniciales
                </button>

                <div class="flex items-center gap-2">
                    <button type="button" id="cancel-avatar-studio-btn"
                            class="px-4 py-2.5 rounded-full bg-light-surface border border-light-outline-variant text-azul-caribe text-xs font-semibold hover:bg-aqua-tint cursor-pointer">
                        Cancelar
                    </button>
                    <button type="submit" id="avatar-submit-btn"
                            class="px-6 py-2.5 rounded-full bg-rojo-cta hover:bg-rojo-gotrip text-blanco text-sm font-bold shadow-xs cursor-pointer inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        <span id="avatar-submit-label">Guardar foto de perfil</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(function () {
    const modal = document.getElementById('avatar-studio-modal');
    if (!modal) return;

    const modalTitle = document.getElementById('avatar-modal-title');
    const closeBtn = document.getElementById('close-avatar-studio-btn');
    const cancelBtn = document.getElementById('cancel-avatar-studio-btn');
    const panelUpload = document.getElementById('avatar-panel-upload');
    const panelBuilder = document.getElementById('avatar-panel-builder');
    const randomizeBtn = document.getElementById('avatar-randomize-btn');
    const previewImg = document.getElementById('avatar-live-preview');
    const previewInitials = document.getElementById('avatar-live-initials');
    const previewCaption = document.getElementById('avatar-preview-caption');
    const avatarUrlInput = document.getElementById('avatar-url-input');
    const fileInput = document.getElementById('avatar-file-input');
    const dropzone = document.getElementById('avatar-dropzone');
    const uploadErr = document.getElementById('avatar-upload-error');
    const resetBtn = document.getElementById('avatar-reset-btn');
    const saveForm = document.getElementById('avatar-save-form');
    const submitLabel = document.getElementById('avatar-submit-label');

    const defaultSelfUrl = @json($studioUser['avatar_url'] ?? '');
    const defaultSelfInitials = @json($studioInitials ?: 'TG');

    let studioMode = 'self';
    let pickerCallback = null;
    let currentCaption = '';

    const SKIN_TONES = [
        { id: 'light', label: 'Claro', hex: '#FCD7BD', shade: '#E8B898' },
        { id: 'warm', label: 'Trigueño claro', hex: '#E8B48A', shade: '#CE956A' },
        { id: 'tan', label: 'Trigueño', hex: '#C68642', shade: '#A96D2E' },
        { id: 'deep', label: 'Moreno', hex: '#8D5524', shade: '#714017' },
        { id: 'ebony', label: 'Ébano', hex: '#5A3218', shade: '#42220E' },
    ];

    const HAIR_COLORS = [
        { id: 'black', label: 'Negro', hex: '#1B1D24' },
        { id: 'darkbrown', label: 'Castaño oscuro', hex: '#4A2C1D' },
        { id: 'brown', label: 'Castaño claro', hex: '#8B5A2B' },
        { id: 'blonde', label: 'Rubio', hex: '#D9A441' },
        { id: 'auburn', label: 'Cobrizo', hex: '#B34728' },
        { id: 'gray', label: 'Canoso', hex: '#9AA3AB' },
    ];

    const HAIR_STYLES = [
        { id: 'short', label: 'Corto' },
        { id: 'long', label: 'Largo liso' },
        { id: 'wavy', label: 'Ondulado' },
        { id: 'afro', label: 'Rizado / Afro' },
        { id: 'bun', label: 'Moño alto' },
        { id: 'bald', label: 'Rapado' },
    ];

    const EXPRESSIONS = [
        { id: 'smile', label: 'Sonrisa pana' },
        { id: 'happy', label: 'Alegre' },
        { id: 'cool', label: 'Relajado' },
    ];

    const FACIAL_HAIRS = [
        { id: 'none', label: 'Sin barba' },
        { id: 'stubble', label: 'Barba corta' },
        { id: 'beard', label: 'Barba llena' },
        { id: 'mustache', label: 'Bigote' },
    ];

    const ACCESSORIES = [
        { id: 'none', label: 'Ninguno' },
        { id: 'glasses', label: 'Lentes' },
        { id: 'sunglasses', label: 'Lentes de sol' },
        { id: 'earrings', label: 'Zarcillos' },
        { id: 'both', label: 'Lentes + Zarcillos' },
    ];

    const BG_PALETTES = [
        { id: 'aqua', label: 'Aqua Caribe', bg: '#CBF3F0', shirt: '#005F73' },
        { id: 'red', label: 'Rojo TripeaGo', bg: '#FFE3DC', shirt: '#E63946' },
        { id: 'sun', label: 'Amarillo Sol', bg: '#FFF1BF', shirt: '#0A9396' },
        { id: 'blue', label: 'Azul Guayana', bg: '#D7EEF7', shirt: '#1D3557' },
        { id: 'coral', label: 'Atardecer', bg: '#FDE2D2', shirt: '#D95D39' },
        { id: 'mint', label: 'Verde Orinoco', bg: '#D8F3DC', shirt: '#2D6A4F' },
    ];

    const SYSTEM_PRESETS = [
        { name: 'Chama PZO', skin: 'warm', hairColor: 'darkbrown', hairStyle: 'long', expression: 'happy', facialHair: 'none', accessory: 'earrings', bg: 'red' },
        { name: 'Pana Clásico', skin: 'tan', hairColor: 'black', hairStyle: 'short', expression: 'smile', facialHair: 'stubble', accessory: 'none', bg: 'aqua' },
        { name: 'Rizos Caribe', skin: 'deep', hairColor: 'black', hairStyle: 'afro', expression: 'happy', facialHair: 'none', accessory: 'earrings', bg: 'sun' },
        { name: 'Full Cool', skin: 'light', hairColor: 'brown', hairStyle: 'wavy', expression: 'cool', facialHair: 'beard', accessory: 'sunglasses', bg: 'blue' },
        { name: 'Ejecutiva', skin: 'warm', hairColor: 'black', hairStyle: 'bun', expression: 'smile', facialHair: 'none', accessory: 'both', bg: 'mint' },
        { name: 'Veterano', skin: 'ebony', hairColor: 'gray', hairStyle: 'bald', expression: 'smile', facialHair: 'mustache', accessory: 'glasses', bg: 'coral' },
    ];

    let state = { ...SYSTEM_PRESETS[0] };

    function renderAvatarSvg(cfg) {
        const skin = SKIN_TONES.find(s => s.id === cfg.skin) || SKIN_TONES[1];
        const hair = HAIR_COLORS.find(h => h.id === cfg.hairColor) || HAIR_COLORS[0];
        const pal = BG_PALETTES.find(b => b.id === cfg.bg) || BG_PALETTES[0];

        let hairBack = '';
        if (cfg.hairStyle === 'long') {
            hairBack = `<path d="M44 96 C40 132 42 174 54 192 L146 192 C158 174 160 132 156 96 C152 52 132 34 100 34 C68 34 48 52 44 96 Z" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'wavy') {
            hairBack = `<path d="M42 98 C35 126 46 154 44 178 C54 186 68 184 74 176 L126 176 C132 184 146 186 156 178 C154 154 165 126 158 98 C153 50 132 34 100 34 C68 34 47 50 42 98 Z" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'afro') {
            hairBack = `<circle cx="100" cy="84" r="56" fill="${hair.hex}"/><circle cx="56" cy="76" r="24" fill="${hair.hex}"/><circle cx="144" cy="76" r="24" fill="${hair.hex}"/><circle cx="72" cy="46" r="22" fill="${hair.hex}"/><circle cx="128" cy="46" r="22" fill="${hair.hex}"/><circle cx="100" cy="38" r="24" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'bun') {
            hairBack = `<circle cx="100" cy="30" r="20" fill="${hair.hex}"/><ellipse cx="100" cy="72" rx="46" ry="38" fill="${hair.hex}"/>`;
        }

        let hairFront = '';
        if (cfg.hairStyle === 'short') {
            hairFront = `<path d="M56 88 C56 54 74 40 100 40 C126 40 144 54 144 88 C138 68 124 62 100 62 C76 62 62 68 56 88 Z" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'long' || cfg.hairStyle === 'wavy') {
            hairFront = `<path d="M54 92 C54 52 74 38 100 38 C126 38 146 52 146 92 C136 66 118 58 98 62 C78 66 64 74 54 92 Z" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'bun') {
            hairFront = `<path d="M56 88 C58 54 76 42 100 42 C124 42 142 54 144 88 C134 66 120 60 100 60 C80 60 66 66 56 88 Z" fill="${hair.hex}"/>`;
        } else if (cfg.hairStyle === 'afro') {
            hairFront = `<path d="M58 84 C64 60 80 54 100 54 C120 54 136 60 142 84 C132 68 118 64 100 64 C82 64 68 68 58 84 Z" fill="${hair.hex}"/>`;
        }

        let facialHair = '';
        if (cfg.facialHair === 'stubble') {
            facialHair = `<path d="M62 114 C64 144 80 156 100 156 C120 156 136 144 138 114 C132 132 120 142 100 142 C80 142 68 132 62 114 Z" fill="${hair.hex}" opacity="0.32"/>`;
        } else if (cfg.facialHair === 'beard') {
            facialHair = `<path d="M60 110 C60 148 78 162 100 162 C122 162 140 148 140 110 C132 126 120 132 100 132 C80 132 68 126 60 110 Z" fill="${hair.hex}"/><path d="M84 126 Q100 120 116 126 Q100 133 84 126 Z" fill="${hair.hex}"/>`;
        } else if (cfg.facialHair === 'mustache') {
            facialHair = `<path d="M80 126 Q90 118 100 123 Q110 118 120 126 Q110 130 100 127 Q90 130 80 126 Z" fill="${hair.hex}"/>`;
        }

        let mouth = `<path d="M86 132 Q100 143 114 132" stroke="#6E2C2C" stroke-width="3.5" stroke-linecap="round" fill="none"/>`;
        if (cfg.expression === 'happy') {
            mouth = `<path d="M84 130 Q100 147 116 130 Z" fill="#FFFFFF" stroke="#6E2C2C" stroke-width="2.5" stroke-linejoin="round"/>`;
        } else if (cfg.expression === 'cool') {
            mouth = `<path d="M89 133 Q102 137 113 130" stroke="#6E2C2C" stroke-width="3.2" stroke-linecap="round" fill="none"/>`;
        }

        let accessories = '';
        if (cfg.accessory === 'glasses' || cfg.accessory === 'both') {
            accessories += `<g stroke="#1D3557" stroke-width="3" fill="rgba(255,255,255,0.28)"><rect x="67" y="95" width="26" height="17" rx="6"/><rect x="107" y="95" width="26" height="17" rx="6"/><line x1="93" y1="103" x2="107" y2="103"/></g>`;
        } else if (cfg.accessory === 'sunglasses') {
            accessories += `<g stroke="#111827" stroke-width="3" fill="#1F2937"><rect x="66" y="94" width="28" height="18" rx="6"/><rect x="106" y="94" width="28" height="18" rx="6"/><line x1="94" y1="102" x2="106" y2="102"/><line x1="71" y1="99" x2="80" y2="99" stroke="rgba(255,255,255,0.35)" stroke-width="2"/><line x1="111" y1="99" x2="120" y2="99" stroke="rgba(255,255,255,0.35)" stroke-width="2"/></g>`;
        }
        if (cfg.accessory === 'earrings' || cfg.accessory === 'both') {
            accessories += `<circle cx="53" cy="122" r="4.2" fill="#F4C430" stroke="#B8860B" stroke-width="1.2"/><circle cx="147" cy="122" r="4.2" fill="#F4C430" stroke="#B8860B" stroke-width="1.2"/>`;
        }

        return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200" width="256" height="256">
            <rect width="200" height="200" rx="100" fill="${pal.bg}"/>
            <circle cx="162" cy="44" r="24" fill="#FFFFFF" opacity="0.35"/>
            <circle cx="36" cy="158" r="18" fill="#FFFFFF" opacity="0.25"/>
            ${hairBack}
            <path d="M36 202 C40 166 64 154 100 154 C136 154 160 166 164 202 Z" fill="${pal.shirt}"/>
            <path d="M84 155 Q100 172 116 155" fill="${skin.shade}"/>
            <rect x="86" y="138" width="28" height="24" rx="10" fill="${skin.shade}"/>
            <circle cx="55" cy="108" r="9" fill="${skin.shade}"/>
            <circle cx="145" cy="108" r="9" fill="${skin.shade}"/>
            <rect x="58" y="54" width="84" height="98" rx="42" fill="${skin.hex}"/>
            <ellipse cx="75" cy="117" rx="7" ry="4" fill="#E63946" opacity="0.16"/>
            <ellipse cx="125" cy="117" rx="7" ry="4" fill="#E63946" opacity="0.16"/>
            <path d="M72 93 Q80 88 88 92" stroke="${hair.hex}" stroke-width="3.2" stroke-linecap="round" fill="none"/>
            <path d="M112 92 Q120 88 128 93" stroke="${hair.hex}" stroke-width="3.2" stroke-linecap="round" fill="none"/>
            <circle cx="80" cy="103" r="4.5" fill="#1F2937"/>
            <circle cx="120" cy="103" r="4.5" fill="#1F2937"/>
            <circle cx="81.6" cy="101.5" r="1.5" fill="#FFFFFF"/>
            <circle cx="121.6" cy="101.5" r="1.5" fill="#FFFFFF"/>
            <path d="M100 103 L97 116 Q100 119 104 116" stroke="${skin.shade}" stroke-width="2.6" stroke-linecap="round" fill="none"/>
            ${facialHair}
            ${mouth}
            ${hairFront}
            ${accessories}
        </svg>`;
    }

    function svgToDataUri(svgStr) {
        return 'data:image/svg+xml;base64,' + btoa(unescape(encodeURIComponent(svgStr)));
    }

    function setPreview(dataUri, caption) {
        avatarUrlInput.value = dataUri || '';
        currentCaption = caption || '';
        if (dataUri) {
            previewImg.src = dataUri;
            previewImg.classList.remove('hidden');
            previewInitials.classList.add('hidden');
        } else {
            previewImg.src = '';
            previewImg.classList.add('hidden');
            previewInitials.classList.remove('hidden');
        }
        if (caption) previewCaption.textContent = caption;
    }

    function updateBuilderPreview() {
        const uri = svgToDataUri(renderAvatarSvg(state));
        setPreview(uri, 'Avatar generado según características físicas');
    }

    function renderSwatches(containerId, items, stateKey, colorKey) {
        const el = document.getElementById(containerId);
        if (!el) return;
        el.innerHTML = items.map(item => {
            const active = state[stateKey] === item.id;
            return `<button type="button" data-val="${item.id}" title="${item.label}"
                class="w-8 h-8 rounded-full border-2 cursor-pointer transition ${active ? 'border-rojo-cta ring-2 ring-rojo-cta/30 scale-110' : 'border-light-outline-variant hover:scale-105'}"
                style="background-color: ${item[colorKey]};"></button>`;
        }).join('');
        el.onclick = (e) => {
            const btn = e.target.closest('button[data-val]');
            if (!btn) return;
            state[stateKey] = btn.getAttribute('data-val');
            renderAllTraitControls();
            updateBuilderPreview();
        };
    }

    function renderPills(containerId, items, stateKey) {
        const el = document.getElementById(containerId);
        if (!el) return;
        el.innerHTML = items.map(item => {
            const active = state[stateKey] === item.id;
            return `<button type="button" data-val="${item.id}"
                class="px-2.5 py-1.5 rounded-full text-[11px] font-bold cursor-pointer transition ${active ? 'bg-azul-caribe text-blanco shadow-xs' : 'bg-light-surface-ivory border border-light-outline-variant text-azul-caribe hover:bg-aqua-tint'}">
                ${item.label}
            </button>`;
        }).join('');
        el.onclick = (e) => {
            const btn = e.target.closest('button[data-val]');
            if (!btn) return;
            state[stateKey] = btn.getAttribute('data-val');
            renderAllTraitControls();
            updateBuilderPreview();
        };
    }

    function renderPresets() {
        const grid = document.getElementById('avatar-presets-grid');
        if (!grid) return;
        grid.innerHTML = SYSTEM_PRESETS.map((preset, idx) => {
            const uri = svgToDataUri(renderAvatarSvg(preset));
            return `<button type="button" data-preset="${idx}"
                class="p-2 rounded-2xl bg-light-surface-ivory border border-light-outline-variant hover:border-aqua-splash hover:bg-aqua-tint flex flex-col items-center gap-1 cursor-pointer transition">
                <img src="${uri}" alt="${preset.name}" class="w-12 h-12 rounded-full border border-blanco shadow-xs">
                <span class="text-[10px] font-bold text-azul-caribe truncate max-w-full">${preset.name}</span>
            </button>`;
        }).join('');
        grid.onclick = (e) => {
            const btn = e.target.closest('button[data-preset]');
            if (!btn) return;
            const p = SYSTEM_PRESETS[Number(btn.getAttribute('data-preset'))];
            if (!p) return;
            state = { ...p };
            renderAllTraitControls();
            updateBuilderPreview();
        };
    }

    function renderAllTraitControls() {
        renderSwatches('trait-skin', SKIN_TONES, 'skin', 'hex');
        renderSwatches('trait-hair-color', HAIR_COLORS, 'hairColor', 'hex');
        renderPills('trait-hair-style', HAIR_STYLES, 'hairStyle');
        renderPills('trait-expression', EXPRESSIONS, 'expression');
        renderPills('trait-facial-hair', FACIAL_HAIRS, 'facialHair');
        renderPills('trait-accessory', ACCESSORIES, 'accessory');
        renderSwatches('trait-bg', BG_PALETTES, 'bg', 'bg');
    }

    function switchTab(tab) {
        const isBuilder = tab === 'builder';
        panelUpload.classList.toggle('hidden', isBuilder);
        panelBuilder.classList.toggle('hidden', !isBuilder);
        randomizeBtn.classList.toggle('hidden', !isBuilder);
        document.querySelectorAll('.avatar-tab-btn').forEach(btn => {
            const active = btn.getAttribute('data-avatar-tab') === tab;
            btn.className = active
                ? 'avatar-tab-btn py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 cursor-pointer transition bg-rojo-cta text-blanco shadow-xs'
                : 'avatar-tab-btn py-2.5 px-3 rounded-xl text-xs sm:text-sm font-bold flex items-center justify-center gap-1.5 cursor-pointer transition text-azul-caribe hover:bg-aqua-tint';
        });
        if (isBuilder) {
            renderPresets();
            renderAllTraitControls();
            updateBuilderPreview();
        }
    }

    function processImageFile(file) {
        uploadErr.classList.add('hidden');
        if (!file || !file.type.startsWith('image/')) {
            uploadErr.textContent = 'Selecciona un archivo de imagen válido (JPG, PNG o WebP).';
            uploadErr.classList.remove('hidden');
            return;
        }
        const reader = new FileReader();
        reader.onload = (ev) => {
            const img = new Image();
            img.onload = () => {
                const size = 256;
                const canvas = document.createElement('canvas');
                canvas.width = size;
                canvas.height = size;
                const ctx = canvas.getContext('2d');
                const minSide = Math.min(img.width, img.height);
                const sx = (img.width - minSide) / 2;
                const sy = (img.height - minSide) / 2;
                ctx.fillStyle = '#FFFFFF';
                ctx.fillRect(0, 0, size, size);
                ctx.drawImage(img, sx, sy, minSide, minSide, 0, 0, size, size);

                let quality = 0.84;
                let dataUri = canvas.toDataURL('image/jpeg', quality);
                while (dataUri.length > 180000 && quality > 0.45) {
                    quality -= 0.1;
                    dataUri = canvas.toDataURL('image/jpeg', quality);
                }
                const kb = Math.round((dataUri.length * 0.75) / 1024);
                setPreview(dataUri, `Foto recortada 256×256 (${kb} KB)`);
            };
            img.onerror = () => {
                uploadErr.textContent = 'No se pudo leer la imagen seleccionada.';
                uploadErr.classList.remove('hidden');
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    }

    const closeModal = () => modal.classList.add('hidden');

    window.tripeagoOpenAvatarStudio = function (opts) {
        const cfg = opts || {};
        studioMode = cfg.mode === 'picker' ? 'picker' : 'self';
        pickerCallback = typeof cfg.onSelect === 'function' ? cfg.onSelect : null;

        if (modalTitle) {
            modalTitle.textContent = cfg.title || (studioMode === 'picker'
                ? 'Elegir foto o avatar para nuevo registro'
                : 'Tu foto de perfil en TripeaGo');
        }
        if (submitLabel) {
            submitLabel.textContent = studioMode === 'picker'
                ? 'Usar esta foto / avatar'
                : 'Guardar foto de perfil';
        }
        previewInitials.textContent = cfg.initials || defaultSelfInitials;

        const initUrl = studioMode === 'picker' ? (cfg.currentUrl || '') : defaultSelfUrl;
        setPreview(
            initUrl,
            initUrl
                ? 'Imagen actual lista. Puedes subir otra o armar un avatar físico.'
                : 'Sube una foto de tu dispositivo o arma un avatar según características físicas.'
        );
        if (fileInput) fileInput.value = '';
        uploadErr?.classList.add('hidden');
        switchTab(cfg.initialTab === 'builder' ? 'builder' : 'upload');
        modal.classList.remove('hidden');
    };

    closeBtn?.addEventListener('click', closeModal);
    cancelBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
    document.querySelectorAll('.avatar-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => switchTab(btn.getAttribute('data-avatar-tab')));
    });
    fileInput?.addEventListener('change', () => {
        if (fileInput.files && fileInput.files[0]) processImageFile(fileInput.files[0]);
    });
    dropzone?.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('bg-aqua-soft');
    });
    dropzone?.addEventListener('dragleave', () => dropzone.classList.remove('bg-aqua-soft'));
    dropzone?.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('bg-aqua-soft');
        if (e.dataTransfer?.files?.[0]) processImageFile(e.dataTransfer.files[0]);
    });
    randomizeBtn?.addEventListener('click', () => {
        const pick = (arr) => arr[Math.floor(Math.random() * arr.length)].id;
        state = {
            skin: pick(SKIN_TONES),
            hairColor: pick(HAIR_COLORS),
            hairStyle: pick(HAIR_STYLES),
            expression: pick(EXPRESSIONS),
            facialHair: pick(FACIAL_HAIRS),
            accessory: pick(ACCESSORIES),
            bg: pick(BG_PALETTES),
        };
        renderAllTraitControls();
        updateBuilderPreview();
    });
    resetBtn?.addEventListener('click', () => {
        setPreview('', 'Se mostrarán las iniciales.');
        if (studioMode === 'picker' && pickerCallback) {
            pickerCallback('', 'Solo iniciales');
            closeModal();
        } else {
            saveForm?.submit();
        }
    });
    saveForm?.addEventListener('submit', (e) => {
        if (studioMode === 'picker' && pickerCallback) {
            e.preventDefault();
            pickerCallback(avatarUrlInput.value || '', currentCaption || 'Imagen seleccionada');
            closeModal();
        }
    });
})();
</script>
