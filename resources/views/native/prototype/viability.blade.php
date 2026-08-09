<column ref="prototype-root" fill class="bg-theme-background text-theme-on-surface">

    {{--
      Bloque 1 — Feed simulado (50 filas estáticas, en memoria).
      RN-2: el feed es estático y viene de #[Computed(persist: true)] para que
      no se recalcule en cada pulsación (§7.6).
      RN-3: key="row-..." estable por fila; no el índice del loop.
    --}}
    <list ref="feed-list" class="flex-1 w-full" plain>
        @foreach ($feedRows as $row)
            <row
                ref="feed-row"
                key="{{ $row['id'] }}"
                class="px-4 py-3 items-center gap-2 border-b border-theme-outline"
            >
                <column class="flex-1">
                    <text class="text-sm text-theme-on-surface">{{ $row['payee'] }}</text>
                    <text class="text-xs text-theme-on-surface-variant">{{ $row['date'] }}</text>
                </column>
                <text class="text-sm text-theme-on-surface">{{ $row['amount'] }}</text>
            </row>
        @endforeach
    </list>

    {{--
      Bloque 2 — Lista de sugerencias (visible solo en modo de búsqueda).
      El prototipo no la llena — solo muestra el stub para que el layout adquiera
      la altura correcta.
    --}}
    @if ($mode !== 'numeric' && $mode !== 'palette')
        <column ref="suggestions" class="h-16 px-4 py-2 bg-theme-surface-variant border-t border-theme-outline">
            <text class="text-xs text-theme-on-surface-variant">Buscar: "{{ $searchBuffer }}"</text>
        </column>
    @endif

    {{--
      Bloque 3 — Línea de entrada (§7.3). Signo tocable + amountBuffer de solo
      lectura. RN-1: nunca hay input nativo enfocado (§7.2).
    --}}
    <row class="w-full items-center justify-between px-6 py-4 bg-theme-background">
        <pressable ref="entry-sign" class="px-2" @tap="tapSign">
            <text
                class="text-2xl {{ $type === 'expense' ? 'text-theme-destructive' : 'text-theme-primary' }}"
                a11y-label="Cambiar tipo a {{ $type === 'expense' ? 'ingreso' : 'gasto' }}"
            >
                {{ $type === 'expense' ? '−' : '+' }}
            </text>
        </pressable>
        <text
            ref="entry-amount"
            class="flex-1 text-right text-3xl font-bold text-theme-on-surface"
        >
            {{ $amountBuffer ?: '0,00' }}
        </text>
    </row>

    {{--
      Bloque 4 — Franja de pills (§7.3).
      Orden FIJO: cuenta · fecha · categoría · comercio · moneda.
      Las pills siempre visibles llevan valor; las que a menudo están vacías
      se muestran solo si tienen valor (§7.3).
      En el prototipo los datos son ficticios pero la estructura es real.
    --}}
    <row ref="pill-bar" class="w-full items-center px-4 py-2 gap-2 bg-theme-background overflow-hidden">
        <row ref="pill-cuenta" class="flex-row items-center px-3 py-1 rounded-full bg-theme-surface-variant" @tap="tapPillCuenta">
            <icon name="creditcard.fill" class="text-theme-on-surface-variant" :size="12" />
            <text class="ml-1 text-xs text-theme-on-surface-variant">Efectivo</text>
        </row>
        <row ref="pill-fecha" class="flex-row items-center px-3 py-1 rounded-full bg-theme-surface-variant">
            <icon name="clock" class="text-theme-on-surface-variant" :size="12" />
            <text class="ml-1 text-xs text-theme-on-surface-variant">Hoy</text>
        </row>
        @if ($categoryIdSet)
            <row ref="pill-categoria" class="flex-row items-center px-3 py-1 rounded-full bg-theme-surface-variant">
                <text class="text-xs text-theme-on-surface-variant">Comida</text>
            </row>
        @endif
        <row ref="pill-comercio" class="flex-row items-center px-3 py-1 rounded-full bg-theme-surface-variant">
            <text class="text-xs text-theme-on-surface-variant">Farmatodo</text>
        </row>
        <row ref="pill-moneda" class="flex-row items-center px-3 py-1 rounded-full bg-theme-surface-variant">
            <text class="text-xs text-theme-on-surface-variant">Bs</text>
        </row>
    </row>

    {{--
      Bloque 5 — Botonera activa. RN-9 (CA-(-1).3): numeric y qwerty tienen
      la MISMA altura fija, para que cambiar de modo no desplace nada por encima
      de la franja de pills.
    --}}
    @if ($mode === 'numeric')
        @include('native.prototype.partials.numeric-keyboard')
    @elseif ($mode === 'palette')
        @include('native.prototype.partials.palette')
    @else
        @include('native.prototype.partials.qwerty-keyboard')
    @endif

</column>
