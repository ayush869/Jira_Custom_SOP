<template>
    <div class="flex min-h-screen items-center justify-center bg-gradient-to-br from-blue-600 to-indigo-800 p-4">
        <div class="w-full max-w-sm">
            <div class="mb-6 text-center text-3xl font-bold text-white"><span class="rounded bg-white px-2 text-blue-700">TF</span> TaskFlow</div>
            <div class="card p-6 shadow-xl"><slot /></div>
        </div>
    </div>
</template>
