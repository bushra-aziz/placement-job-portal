<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    company: Object,
    sizes: Array,
});

const form = useForm({
    name: props.company?.name ?? '',
    industry: props.company?.industry ?? '',
    size: props.company?.size ?? '',
    website: props.company?.website ?? '',
    city: props.company?.city ?? '',
    description: props.company?.description ?? '',
});

const submit = () => {
    const payload = form.transform((data) => ({ ...data, size: data.size || null }));
    props.company
        ? payload.put(route('employer.company.update', props.company.id), { preserveScroll: true })
        : payload.post(route('employer.company.store'));
};
</script>

<template>
    <Head title="Company Profile" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                {{ company ? 'Company Profile' : 'Create your Company' }}
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
                <div v-if="company" class="mb-4 rounded-md p-4 text-sm" :class="company.verified_at ? 'bg-green-50 text-green-800' : 'bg-yellow-50 text-yellow-800'">
                    {{ company.verified_at ? 'Verified company: you can publish opportunities.' : 'Pending admin verification: you can save drafts but not publish yet.' }}
                    <Link v-if="company" :href="route('employer.opportunities.index')" class="ms-2 underline">Manage opportunities</Link>
                </div>

                <form class="space-y-5 bg-white p-6 shadow sm:rounded-lg" @submit.prevent="submit">
                    <div>
                        <InputLabel for="name" value="Company name" />
                        <TextInput id="name" v-model="form.name" class="mt-1 block w-full" required />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <InputLabel for="industry" value="Industry" />
                            <TextInput id="industry" v-model="form.industry" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.industry" />
                        </div>
                        <div>
                            <InputLabel for="size" value="Size" />
                            <select id="size" v-model="form.size" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option value="">Not specified</option>
                                <option v-for="size in sizes" :key="size" :value="size">{{ size }} employees</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.size" />
                        </div>
                        <div>
                            <InputLabel for="city" value="City" />
                            <TextInput id="city" v-model="form.city" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.city" />
                        </div>
                    </div>
                    <div>
                        <InputLabel for="website" value="Website" />
                        <TextInput id="website" v-model="form.website" type="url" placeholder="https://" class="mt-1 block w-full" />
                        <InputError class="mt-2" :message="form.errors.website" />
                    </div>
                    <div>
                        <InputLabel for="description" value="About the company" />
                        <textarea id="description" v-model="form.description" rows="4" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" />
                        <InputError class="mt-2" :message="form.errors.description" />
                    </div>
                    <div class="flex items-center gap-4">
                        <PrimaryButton :disabled="form.processing">{{ company ? 'Save changes' : 'Create company' }}</PrimaryButton>
                        <span v-if="form.recentlySuccessful" class="text-sm text-gray-600">Saved.</span>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
