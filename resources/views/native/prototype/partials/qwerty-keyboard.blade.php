{{--
  QWERTY (§7.5). Misma rejilla base, 3 filas de letras + fila final de
  controles (espacio, retroceso, confirmar). La misma botonera sirve para los
  modos field-* y filtra por el catálogo que corresponda; en el prototipo no
  cambia el contenido — solo el destino del confirmar.

  CA-(-1).3: altura fija h-60 — debe igualar a numeric.

  RN-1: nunca un input nativo enfocado (§7.2). Toda la entrada viene de
  pulsaciones sobre pressables. El monto se acumula en amountBuffer.
  En modo de campo (cat/comercio) la pulsación se va a searchBuffer.
--}}
<column ref="keyboard-qwerty" class="w-full h-60 bg-theme-surface px-2 py-2 gap-1">

    {{--
      Filas de letras. Cada tecla recibe su propio ref único según la letra.
    --}}
    <row class="flex-1 gap-1">
        @foreach (['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p'] as $letter)
            <pressable
                ref="key-q-{{ $letter }}"
                class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant"
                @tap="tapDigit('{{ $letter }}')"
            >
                <text class="text-base text-theme-on-surface">{{ strtoupper($letter) }}</text>
            </pressable>
        @endforeach
    </row>

    <row class="flex-1 gap-1">
        @foreach (['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l'] as $letter)
            <pressable
                ref="key-q-{{ $letter }}"
                class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant"
                @tap="tapDigit('{{ $letter }}')"
            >
                <text class="text-base text-theme-on-surface">{{ strtoupper($letter) }}</text>
            </pressable>
        @endforeach
    </row>

    <row class="flex-1 gap-1">
        @foreach (['z', 'x', 'c', 'v', 'b', 'n', 'm'] as $letter)
            <pressable
                ref="key-q-{{ $letter }}"
                class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant"
                @tap="tapDigit('{{ $letter }}')"
            >
                <text class="text-base text-theme-on-surface">{{ strtoupper($letter) }}</text>
            </pressable>
        @endforeach
        {{-- relleno visual para alinear con la fila de arriba --}}
        <column class="flex-[3]" />
    </row>

    <row class="h-12 gap-1 items-center">
        <pressable class="flex-[2] items-center justify-center rounded-md bg-theme-surface-variant" @tap="tapDigit(' ')">
            <text class="text-sm text-theme-on-surface">Espacio</text>
        </pressable>
        <pressable ref="key-back" class="flex-1 items-center justify-center rounded-md bg-theme-surface-variant" @tap="backspace">
            <icon name="delete.left" class="text-theme-on-surface" :size="20" />
        </pressable>
        <pressable ref="key-confirm" class="flex-1 items-center justify-center rounded-md bg-theme-primary" @tap="tapSave">
            <text class="text-sm text-theme-on-primary">Confirmar</text>
        </pressable>
    </row>

</column>
