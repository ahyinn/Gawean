@csrf
<div class="space-y-5">
    <div>
        <label class="label" for="title">Judul jasa</label>
        <input type="text" id="title" name="title" value="{{ old('title', $service->title ?? '') }}" maxlength="255" class="field @error('title') is-invalid @enderror" placeholder="Mis. Desain logo minimalis untuk brand UMKM">
        @error('title')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="grid gap-5 sm:grid-cols-2">
        <div>
            <label class="label" for="category_id">Kategori</label>
            <select id="category_id" name="category_id" class="field @error('category_id') is-invalid @enderror">
                <option value="">-- Pilih --</option>
                @foreach($categories as $category)
                    <option value="{{ $category->id }}" @selected(old('category_id', $service->category_id ?? '') == $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            @error('category_id')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div>
            <label class="label" for="price">Harga (Rp)</label>
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-3 grid place-items-center text-sm text-mute">Rp</span>
                <input type="number" min="0" id="price" name="price" value="{{ old('price', $service->price ?? '') }}" class="field pl-10 @error('price') is-invalid @enderror">
            </div>
            @error('price')<div class="err">{{ $message }}</div>@enderror
        </div>
    </div>
    <div>
        <label class="label" for="description">Deskripsi</label>
        <textarea id="description" name="description" rows="7" class="field @error('description') is-invalid @enderror" placeholder="Jelaskan apa yang client dapatkan, proses pengerjaan, dan hal yang perlu disiapkan client.">{{ old('description', $service->description ?? '') }}</textarea>
        @error('description')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div data-drop>
        <label class="label" for="image">Gambar jasa <span class="font-normal text-mute">(opsional, maks 2 MB)</span></label>
        @if(! empty($service->image))
            <img src="{{ asset('storage/'.$service->image) }}" alt="Gambar saat ini" class="mb-3 h-32 rounded-lg border border-line object-cover">
            <p class="help mb-2">Gambar saat ini. Pilih file baru untuk menggantinya.</p>
        @endif
        <div class="drop">
            <i class="bi bi-cloud-arrow-up text-3xl text-g600"></i>
            <p class="mt-2 text-sm text-mute">Tarik gambar ke sini atau pilih file</p>
            <input type="file" id="image" name="image" accept="image/*" class="mx-auto mt-3 block w-full max-w-xs text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-g100 file:px-4 file:py-2 file:font-medium file:text-g800 hover:file:bg-g200 @error('image') is-invalid @enderror">
            <span data-drop-name class="help block"></span>
            <img data-drop-preview hidden alt="Pratinjau" class="mx-auto mt-3 h-32 rounded-lg border border-line object-cover">
        </div>
        @error('image')<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="flex flex-wrap gap-3 pt-2">
        <button class="btn btn-primary px-8">Simpan</button>
        <a href="{{ route('services.mine') }}" class="btn btn-outline">Batal</a>
    </div>
</div>
