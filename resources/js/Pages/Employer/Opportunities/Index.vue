<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    company: Object,
    opportunities: Object,
});

const destroy = (opportunity) => {
    if (confirm(`Archive "${opportunity.title}"?`)) {
        router.delete(route('employer.opportunities.destroy', opportunity.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Opportunities" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ company.name }}: Opportunities</h2>
                <Link :href="route('employer.opportunities.create')" class="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white">
                    New opportunity
                </Link>
            </div>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                <div class="overflow-hidden bg-white shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-3">Title</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3">Type</th>
                                <th class="px-4 py-3">City</th>
                                <th class="px-4 py-3">Applications</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="o in opportunities.data" :key="o.id">
                                <td class="px-4 py-3 font-medium text-gray-900">{{ o.title }}</td>
                                <td class="px-4 py-3">{{ o.status }}</td>
                                <td class="px-4 py-3">{{ o.type }} · {{ o.work_mode }}</td>
                                <td class="px-4 py-3">{{ o.city ?? 'Remote' }}</td>
                                <td class="px-4 py-3">{{ o.applications_count }}</td>
                                <td class="space-x-3 px-4 py-3 text-right">
                                    <Link :href="route('employer.opportunities.edit', o.id)" class="text-indigo-600 hover:underline">Edit</Link>
                                    <button class="text-red-600 hover:underline" @click="destroy(o)">Archive</button>
                                </td>
                            </tr>
                            <tr v-if="!opportunities.data.length">
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">No opportunities yet.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="opportunities.last_page > 1" class="mt-4 flex gap-2">
                    <template v-for="link in opportunities.links" :key="link.label">
                        <Link
                            v-if="link.url"
                            :href="link.url"
                            class="rounded border px-3 py-1 text-sm"
                            :class="link.active ? 'bg-gray-800 text-white' : 'bg-white'"
                            v-html="link.label"
                        />
                    </template>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
