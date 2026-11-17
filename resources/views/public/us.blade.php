@extends('layouts.app')

{{-- Los errores se muestran en el formulario, no como toast --}}
@section('inline-errors', 'true')

@section('content')
<div class="home-band us-page">
    <div class="contenedor us-layout">
        <img class="us-photo" src="{{ asset('images/base/apacheta.webp') }}" width="970" height="500"
            alt="Una apacheta de piedras apiladas frente a cerros nevados de la cordillera">

        <div class="us-body">
            <h1 class="band-title">Por qué existe Apacheta</h1>

            <p>Una apacheta es el montículo de piedras que se levanta en los pasos de la cordillera: cada persona que pasa suma una piedra, y así el camino queda marcado para quien viene detrás. Eso queremos ser para la escalada.</p>

            <p>El proyecto nace de un grupo de amigos con ganas de documentar todos los sectores de escalada que podamos, de una forma que nos guste tanto por cómo se ve como por lo útil que es en la roca.</p>

            <blockquote class="us-quote">
                <p>Documentamos la escalada para mejorar cada salida a la roca y fortalecer la comunidad.</p>
            </blockquote>

            <p>Queremos que quienes escalan no sean solo lectores: que puedan sumar sectores, compartir su beta y escribir en el blog lo que han aprendido.</p>

            {{-- Colaborar es editar la guía (cuenta verificada), no escribir un correo: cada visitante ve su siguiente
                 paso real, como la invitación de la portada. El formulario queda para todo lo demás. --}}
            <p>Si conoces un sector que no está en la guía, súmalo tú: con tu cuenta verificada puedes agregar sectores y corregir los que ya están. Para todo lo demás, escríbenos. Entre todos podemos hacer de Apacheta una guía útil para cualquier escalador.</p>

            <div class="us-actions">
                @can('create', App\Models\Spot::class)
                    <a href="{{ route('spots.community.create') }}" class="button-primary">Agregar un sector</a>
                @else
                    @auth
                        <a href="{{ route('verification.notice') }}" class="button-primary">Verificar mi correo</a>
                    @else
                        <a href="{{ route('register') }}" class="button-primary">Crear cuenta</a>
                    @endauth
                @endcan
                <a href="#contacto" class="button-outline">Escríbenos</a>
            </div>
        </div>
    </div>

    <section class="contenedor us-contact" id="contacto" aria-labelledby="form-card-title">
        <x-form-card title="Hablemos" :heading-level="2"
            lead="¿Quieres colaborar, encontraste un error o tienes una consulta? Escríbenos."
            :photo="false">
            <form method="POST" class="form-card-form" action="{{ route('public.submit') }}" novalidate>
                @csrf
                <x-field name="contact.name" label="Nombre" required autocomplete="name" />
                <x-field name="contact.email" label="Correo" type="email" required autocomplete="email" />

                {{-- Los value llegan tal cual al asunto del correo; el servidor solo acepta estos (CONTACT_PURPOSES) --}}
                <x-field name="contact.purpose" label="¿Sobre qué nos escribes?" as="select" required>
                    <option value="" disabled @selected(! old('contact.purpose'))>Elige una opción</option>
                    @foreach (App\Http\Controllers\PublicPageController::CONTACT_PURPOSES as $value => $label)
                        <option value="{{ $value }}" @selected(old('contact.purpose') === $value)>{{ $label }}</option>
                    @endforeach
                </x-field>

                <x-field name="contact.message" label="Mensaje" as="textarea" rows="5" required maxlength="3000" />

                {{-- Trampa para bots: fuera de la vista y del Tab; una persona no la llena (submit finge el envío si viene llena) --}}
                <div class="sr-only" aria-hidden="true">
                    <label for="contact-website">No llenes este campo</label>
                    <input type="text" id="contact-website" name="contact[website]" tabindex="-1" autocomplete="off">
                </div>

                <button type="submit" class="button-primary form-card-submit">Enviar mensaje</button>
            </form>
        </x-form-card>
    </section>
</div>
@endsection
