{{--
    Server-side validation summary.

    Most forms mark each field with @error, which is the right place for the
    message - but only if the person is looking at that field. On a long form
    the first mistake can sit below the fold, so every form that posts also
    gets this block above it: one plain sentence and the list of what needs
    attention. app.js scrolls to the first item and focuses its field.
--}}
@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <x-icon name="alert" size="18" class="ico" />
        <div>
            <strong>{{ $errors->count() === 1 ? 'One field needs attention before this can be saved.' : $errors->count().' fields need attention before this can be saved.' }}</strong>
            <ul>
                @foreach ($errors->all() as $message)
                    <li class="error">{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
