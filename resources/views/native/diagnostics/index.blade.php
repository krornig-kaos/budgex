<column class="w-full h-full bg-theme-background text-theme-on-surface p-4 gap-3" ref="diagnostics-root">

    <text ref="diagnostics-title" font="accent" class="text-xl mb-1">Diagnóstico</text>

    <row class="w-full justify-between items-center p-3 bg-theme-surface rounded-theme-lg border border-theme-outline" ref="diagnostics-status">
        <text class="text-theme-on-surface-variant">Estado general</text>
        @if($totalOk)
            <text class="text-theme-primary" ref="diagnostics-status-ok">OK</text>
        @else
            <text class="text-theme-destructive" ref="diagnostics-status-bad">Con violaciones</text>
        @endif
    </row>

    <column class="w-full gap-2" ref="diagnostics-invariants">
        @foreach($invariants as $row)
            <row
                key="inv-{{ $row['id'] }}"
                ref="invariant-row"
                class="w-full justify-between items-center p-2 bg-theme-surface rounded-theme-md border border-theme-outline"
            >
                <column class="flex-1">
                    <text class="text-theme-on-surface">{{ $row['id'] }} — {{ $row['title'] }}</text>
                    @if(! $row['ok'])
                        <text class="text-theme-destructive text-xs" ref="invariant-violations">
                            {{ $row['violations'] }} violacion(es)
                        </text>
                    @else
                        <text class="text-theme-on-surface-variant text-xs">sin violaciones</text>
                    @endif
                </column>
                <text
                    class="{{ $row['ok'] ? 'text-theme-primary' : 'text-theme-destructive' }}"
                    ref="invariant-flag"
                >
                    {{ $row['ok'] ? '✓' : '✗' }}
                </text>
            </row>
        @endforeach
    </column>

    <row class="w-full justify-between items-center p-3 bg-theme-surface rounded-theme-lg border border-theme-outline" ref="diagnostics-schema-version">
        <text class="text-theme-on-surface-variant">Versión del formato de datos</text>
        <text class="text-theme-on-surface" ref="diagnostics-schema-value">{{ $schemaVersion }}</text>
    </row>

</column>
