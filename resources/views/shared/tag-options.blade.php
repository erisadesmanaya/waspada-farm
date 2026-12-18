@php($selectedTags = (array) old('tags', []))
<fieldset class="tag-options" data-tag-options>
    <legend>Penanda fisik</legend>
    @forelse($tagOptions as $tag)
        <label @isset($tag->category_id) data-category="{{ $tag->category_id }}" @endisset>
            <input type="checkbox" name="tags[]" value="{{ $tag->tag }}" @checked(in_array($tag->tag, $selectedTags, true))>
            {{ $tag->tag }}
        </label>
    @empty
        <p>Belum ada penanda yang tersedia.</p>
    @endforelse
    <p data-empty-tags hidden>Belum ada penanda yang tersedia untuk kategori ini.</p>
</fieldset>
