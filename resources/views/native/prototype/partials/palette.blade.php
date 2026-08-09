{{--
  Paleta ⌘ (§7.5). Filtra NOMBRES de parámetro, no valores. Es el segundo
  nivel de modo — cuando se confirma uno, abre el modo de ese campo para que
  el usuario fije el valor. Es el flujo que más árbol reconstruye por
  interacción y por eso [DEBE] estar cubierto en el prototipo.

  CA-(-1).3: la paleta debe tener la MISMA altura que numeric y qwerty
  (h-60), aunque tenga menos filas.
--}}
<column ref="keyboard-palette" class="w-full h-60 bg-theme-surface px-2 py-2 gap-1">

    <text class="text-xs px-2 text-theme-on-surface-variant">Elegir parámetro</text>

    <column ref="palette-list" class="flex-1 gap-1">
        <pressable
            ref="palette-option-0"
            class="flex-row items-center px-4 py-3 rounded-md bg-theme-surface-variant"
            @tap="confirmOption('palette-option-0')"
        >
            <icon name="creditcard.fill" class="text-theme-on-surface-variant" :size="16" />
            <text class="ml-2 text-sm text-theme-on-surface">Cuenta</text>
        </pressable>

        <pressable
            ref="palette-option-1"
            class="flex-row items-center px-4 py-3 rounded-md bg-theme-surface-variant"
            @tap="confirmOption('palette-option-1')"
        >
            <icon name="clock" class="text-theme-on-surface-variant" :size="16" />
            <text class="ml-2 text-sm text-theme-on-surface">Fecha</text>
        </pressable>

        <pressable
            ref="palette-option-2"
            class="flex-row items-center px-4 py-3 rounded-md bg-theme-surface-variant"
            @tap="confirmOption('palette-option-2')"
        >
            <icon name="tag" class="text-theme-on-surface-variant" :size="16" />
            <text class="ml-2 text-sm text-theme-on-surface">Categoría</text>
        </pressable>

        <pressable
            ref="palette-option-3"
            class="flex-row items-center px-4 py-3 rounded-md bg-theme-surface-variant"
            @tap="confirmOption('palette-option-3')"
        >
            <icon name="house" class="text-theme-on-surface-variant" :size="16" />
            <text class="ml-2 text-sm text-theme-on-surface">Comercio</text>
        </pressable>

        <pressable
            ref="palette-option-4"
            class="flex-row items-center px-4 py-3 rounded-md bg-theme-surface-variant"
            @tap="confirmOption('palette-option-4')"
        >
            <icon name="dollarsign.circle" class="text-theme-on-surface-variant" :size="16" />
            <text class="ml-2 text-sm text-theme-on-surface">Moneda</text>
        </pressable>
    </column>

    {{--
      Retroceso con buffer vacío cancela el token y devuelve directo a numeric
      (§7.5 "cancelar con dos niveles de modo"). Como en paleta casi siempre
      está vacío, esto cubre la regla.
    --}}
    <row class="h-12 gap-1 items-center justify-end">
        <pressable ref="key-back" class="px-4 py-2 rounded-md bg-theme-surface-variant" @tap="backspace">
            <text class="text-sm text-theme-on-surface">Cancelar</text>
        </pressable>
    </row>

</column>
