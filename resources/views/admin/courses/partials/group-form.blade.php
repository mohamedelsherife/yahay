{{--
    One form for a group and all of its lecture times.
    Expects: $action, $days, $submitLabel; optional: $group (edit mode), $suggestedName.
--}}
@php
    $group = $group ?? null;

    if (session()->hasOldInput()) {
        $rows = old('lectures', []);
    } elseif ($group) {
        $rows = $group->lectures->map(fn ($lecture) => [
            'day' => $lecture->day,
            'start_time' => substr($lecture->start_time, 0, 5),
            'end_time' => substr($lecture->end_time, 0, 5),
            'room' => $lecture->room,
        ])->all();
    } else {
        $rows = [['day' => 'saturday', 'start_time' => '', 'end_time' => '', 'room' => '']];
    }
@endphp

<form action="{{ $action }}" method="POST" class="flat-form group-form" data-group-form>
    @csrf
    @if($group)
        @method('PUT')
    @endif

    @if($errors->any())
        <ul class="error">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif

    <div class="row">
        <div>
            <label for="name">Group Name</label>
            <input type="text" id="name" name="name" value="{{ old('name', $group?->name ?? $suggestedName ?? '') }}" required>
        </div>
        <div>
            <label for="instructor">Instructor <span class="muted">(optional)</span></label>
            <input type="text" id="instructor" name="instructor" value="{{ old('instructor', $group?->instructor) }}">
        </div>
        <div>
            <label for="capacity">Capacity <span class="muted">(optional)</span></label>
            <input type="number" id="capacity" name="capacity" min="1" value="{{ old('capacity', $group?->capacity) }}">
        </div>
    </div>

    <h4>Lecture Times</h4>
    <div class="lecture-row lecture-row--head" aria-hidden="true">
        <span>Day</span><span>From</span><span>To</span><span>Room (optional)</span><span></span>
    </div>

    <div data-lecture-rows>
        @foreach($rows as $key => $row)
            @include('admin.courses.partials.lecture-row', ['key' => $key, 'row' => $row])
        @endforeach
    </div>

    <p class="muted" data-empty-hint @if(count($rows)) hidden @endif>No lecture times. Click "Add lecture time" to add one.</p>

    <div class="group-form__actions">
        <button type="button" class="btn-secondary" data-add-lecture>
            <i class="fa-solid fa-plus"></i> Add lecture time
        </button>
        <button type="submit"><i class="fa-solid fa-floppy-disk"></i> {{ $submitLabel }}</button>
    </div>

    <template data-lecture-template>
        @include('admin.courses.partials.lecture-row', ['key' => '__KEY__', 'row' => ['day' => 'saturday', 'start_time' => '', 'end_time' => '', 'room' => '']])
    </template>
</form>

<script>
    (() => {
        const form = document.currentScript.previousElementSibling;
        const rows = form.querySelector('[data-lecture-rows]');
        const template = form.querySelector('[data-lecture-template]');
        const emptyHint = form.querySelector('[data-empty-hint]');
        const days = @json(array_keys($days));
        let nextKey = Date.now();

        const refresh = () => { emptyHint.hidden = rows.children.length > 0; };

        // New rows copy the previous row's times and room and move to the next day,
        // so a group that meets at the same time on several days takes a few clicks.
        form.querySelector('[data-add-lecture]').addEventListener('click', () => {
            const last = rows.lastElementChild;
            rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__KEY__', nextKey++));
            const row = rows.lastElementChild;

            if (last) {
                const lastDay = last.querySelector('[name$="[day]"]').value;
                row.querySelector('[name$="[day]"]').value = days[(days.indexOf(lastDay) + 1) % days.length];
                for (const field of ['start_time', 'end_time', 'room']) {
                    row.querySelector(`[name$="[${field}]"]`).value = last.querySelector(`[name$="[${field}]"]`).value;
                }
            }

            row.querySelector('select').focus();
            refresh();
        });

        rows.addEventListener('click', (event) => {
            const button = event.target.closest('[data-remove-lecture]');
            if (button) {
                button.closest('.lecture-row').remove();
                refresh();
            }
        });
    })();
</script>
