<div class="detail-note">
    <h4>{{ $sede['nombre'] }}</h4>
    <p class="office-row"><strong>Dirección:</strong> {{ $sede['direccion'] }}</p>
    <p class="office-row"><strong>Días de atención:</strong> {{ $area['dias'] }}</p>
    <p class="office-row"><strong>Horario:</strong> {{ $sede['horario'] }}</p>
    <h4 class="office-contact">Datos de contacto</h4>
    <p><strong>Responsable:</strong> {{ $sede['responsable'] }}</p>
    @isset($sede['telefono'])
        <p><strong>Teléfono:</strong> <a href="tel:+52{{ str_replace(' ', '', $sede['telefono']) }}">{{ $sede['telefono'] }}</a>@isset($sede['extension']) ext. {{ $sede['extension'] }}@endisset</p>
    @endisset
    @isset($sede['correo'])
        <p><strong>Correo:</strong> <a href="mailto:{{ $sede['correo'] }}">{{ $sede['correo'] }}</a></p>
    @endisset
</div>
