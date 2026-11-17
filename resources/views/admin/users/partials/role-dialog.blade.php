{{-- Diálogo "Editar rol" del listado de usuarios (<dialog> nativo). Lo abren los botones con data-role-edit
     (initRoleDialog en app.js), que rellenan el action, el nombre y el rol actual. Las reglas del cambio
     están en User::roleChangeBlocker; los errores vuelven como toast. Estilos: .role-dialog en _panel.scss --}}
<dialog class="confirm-dialog report-dialog role-dialog" data-role-dialog aria-labelledby="role-dialog-title">
    <form method="POST" action="" class="report-dialog-body" data-role-form>
        @csrf
        @method('PATCH')

        <header class="report-dialog-head">
            <span class="material-symbols-rounded report-dialog-icon" aria-hidden="true">admin_panel_settings</span>
            <div>
                <h2 class="report-dialog-title" id="role-dialog-title">Editar rol</h2>
                <p class="report-dialog-subject" data-role-user></p>
            </div>
        </header>

        <x-field name="role" label="Rol" as="select" data-role-select>
            {{-- Solo los roles que quien edita puede dar (Role::grantBlockerFor); el servidor lo vuelve a comprobar --}}
            @foreach ($roles as $option)
                @unless ($option->grantBlockerFor(auth()->user()))
                    <option value="{{ $option->id }}">{{ $option->label() }}</option>
                @endunless
            @endforeach
        </x-field>

        <p class="report-dialog-note">
            Lo que puede hacer cada rol se define en
            @if (auth()->user()->hasPermission('roles.gestionar'))
                <a href="{{ route('admin.roles.index') }}">Roles</a>.
            @else
                Roles.
            @endif
            El cambio se aplica de inmediato.
        </p>

        <div class="confirm-dialog-actions report-dialog-actions">
            <button type="button" class="button-outline" data-role-cancel>Cancelar</button>
            <button type="submit" class="button-primary">Guardar rol</button>
        </div>
    </form>
</dialog>
