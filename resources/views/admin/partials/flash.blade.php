@if (session('status'))<div class="rounded-md bg-green-50 p-4 text-green-800">{{ session('status') }}</div>@endif
@if (session('error'))<div class="rounded-md bg-red-50 p-4 text-red-800">{{ session('error') }}</div>@endif
@if ($errors->any())<div class="rounded-md bg-red-50 p-4 text-red-800"><p>Revisa los campos marcados antes de guardar.</p></div>@endif
