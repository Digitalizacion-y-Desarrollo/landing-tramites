<li @class(['emergency-contact', 'emergency-primary' => $principal ?? false])>
    <div class="emergency-contact-heading">
        <svg aria-hidden="true"><use href="#icon-{{ $contacto['icono'] }}"/></svg>
        <div>
            <h3>{{ $contacto['nombre'] }}</h3>
            <p>{{ $contacto['descripcion'] }}</p>
        </div>
    </div>
    @foreach ($contacto['telefonos'] as $telefono)
        <div class="emergency-phone">
            <a href="tel:{{ $telefono['marcacion'] }}" aria-label="Llamar a {{ $contacto['nombre'] }} al {{ $telefono['numero'] }}">
                <span>{{ $telefono['numero'] }}</span>
                <small>Llamar</small>
            </a>
            <button type="button" data-copy-phone="{{ $telefono['numero'] }}" aria-label="Copiar {{ $telefono['numero'] }}">Copiar</button>
        </div>
    @endforeach
    <a class="emergency-source" href="{{ $contacto['fuente'] }}" aria-label="Fuente oficial de {{ $contacto['nombre'] }}">Fuente oficial</a>
</li>
