{{--
  Rejilla numérica (§7.4) — 4 columnas, 16 posiciones:
  1 2 3 #
  4 5 6 ⌂
  7 8 9 $
  , 0 ⌫ ⌘
  + fila final "guardar" (no cuenta como una tecla de la rejilla)

  CA-(-1).3: altura fija h-60 — debe igualar a la QWERTY.
  refs: key-1..key-9, key-0, key-decimal, key-back, key-hash, key-payee,
        key-currency, key-cmd, key-save
--}}
<column ref="keyboard-numeric" class="w-full h-60 bg-theme-surface px-2 py-2 gap-1">

    <row class="flex-1 gap-1">
        <pressable ref="key-1" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit('1')">
            <text class="text-xl text-theme-on-surface">1</text>
        </pressable>
        <pressable ref="key-2" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit('2')">
            <text class="text-xl text-theme-on-surface">2</text>
        </pressable>
        <pressable ref="key-3" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit('3')">
            <text class="text-xl text-theme-on-surface">3</text>
        </pressable>
        <pressable ref="key-hash" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapHash">
            <text class="text-xl text-theme-on-surface">#</text>
        </pressable>
    </row>

    <row class="flex-1 gap-1">
        <pressable ref="key-4" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit('4')">
            <text class="text-xl text-theme-on-surface">4</text>
        </pressable>
        <pressable ref="key-5" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit('5')">
            <text class="text-xl text-theme-on-surface">5</text>
        </pressable>
        <pressable ref="key-6" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit('6')">
            <text class="text-xl text-theme-on-surface">6</text>
        </pressable>
        <pressable ref="key-payee" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapPayee">
            <icon name="house" class="text-theme-on-surface" :size="20" />
        </pressable>
    </row>

    <row class="flex-1 gap-1">
        <pressable ref="key-7" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit('7')">
            <text class="text-xl text-theme-on-surface">7</text>
        </pressable>
        <pressable ref="key-8" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit('8')">
            <text class="text-xl text-theme-on-surface">8</text>
        </pressable>
        <pressable ref="key-9" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit('9')">
            <text class="text-xl text-theme-on-surface">9</text>
        </pressable>
        <pressable ref="key-currency" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapCurrency">
            <text class="text-xl text-theme-on-surface">$</text>
        </pressable>
    </row>

    <row class="flex-1 gap-1">
        <pressable ref="key-decimal" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDecimal">
            <text class="text-xl text-theme-on-surface">,</text>
        </pressable>
        <pressable ref="key-0" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit('0')">
            <text class="text-xl text-theme-on-surface">0</text>
        </pressable>
        <pressable ref="key-back" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="backspace">
            <icon name="delete.left" class="text-theme-on-surface" :size="20" />
        </pressable>
        <pressable ref="key-cmd" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapPalette">
            <text class="text-xl text-theme-on-surface">⌘</text>
        </pressable>
    </row>

    <pressable ref="key-save" class="h-12 items-center justify-center rounded-md bg-theme-primary" @tap="tapSave">
        <text class="text-sm text-theme-on-primary">Guardar {{ $type === 'expense' ? 'gasto' : 'ingreso' }} {{ $amountBuffer ?: '...' }}</text>
    </pressable>

</column>
