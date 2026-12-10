<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    opportunity: Object,
    skills: Array,
    types: Array,
    workModes: Array,
    statuses: Array,
});

const o = props.opportunity;
const form = useForm({
    title: o?.title ?? '',
    description: o?.description ?? '',
    type: o?.type ?? props.types[0],
    work_mode: o?.work_mode ?? props.workModes[0],
    city: o?.city ?? '',
    salary_min: o?.salary_min ?? null,
    salary_max: o?.salary_max ?? null,
    currency: o?.currency ?? 'PKR',
    closes_at: o?.closes_at ? o.closes_at.slice(0, 10) : '',
    status: o?.status && props.statuses.includes(o.status) ? o.status : 'draft',
    skills: (o?.skills ?? []).map((s) => ({ id: s.id, is_required: Boolean(s.pivot.is_required) })),
});

const hasSkill = (id) => form.skills.some((s) => s.id === id);
const toggleSkill = (id) => {
    form.skills = hasSkill(id) ? form.skills.filter((s) => s.id !== id) : [...form.skills, { id, is_required: true }];
};
const skillName = (id) => props.skills.find((s) => s.id === id)?.name;

const submit = () => {
    const payload = form.transform((data) => ({
        ...data,
        city: data.city || null,
        closes_at: data.closes_at || null,
        salary_min: data.salary_min === '' ? null : data.salary_min,
        salary_max: data.salary_max === '' ? null : data.salary_max,
    }));
    o ? payload.put(route('employer.opportunities.update', o.id)) : payload.post(route('employer.opportunities.store'));
};
</script>

<template>
    <Head :title="o ? 'Edit opportunity' : 'New opportunity'" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">{{ o ? 'Edit opportunity' : 'New opportunity' }}</h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
                <form class="space-y-5 bg-white p-6 shadow sm:rounded-lg" @submit.prevent="submit">
                    <div>
                        <InputLabel for="title" value="Title" />
                        <TextInput id="title" v-model="form.title" class="mt-1 block w-full" required />
                        <InputError class="mt-2" :message="form.errors.title" />
                    </div>
                    <div>
                        <InputLabel for="description" value="Description" />
                        <textarea id="description" v-model="form.description" rows="6" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm" required />
                        <InputError class="mt-2" :message="form.errors.description" />
                    </div>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <InputLabel for="type" value="Type" />
                            <select id="type" v-model="form.type" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option v-for="t in types" :key="t" :value="t">{{ t }}</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.type" />
                        </div>
                        <div>
                            <InputLabel for="work_mode" value="Work mode" />
                            <select id="work_mode" v-model="form.work_mode" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                                <option v-for="m in workModes" :key="m" :value="m">{{ m }}</option>
                            </select>
                            <InputError class="mt-2" :message="form.errors.work_mode" />
                        </div>
                        <div>
                            <InputLabel for="city" value="City" />
                            <TextInput id="city" v-model="form.city" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.city" />
                        </div>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-4">
                        <div>
                            <InputLabel for="salary_min" value="Salary min" />
                            <TextInput id="salary_min" v-model.number="form.salary_min" type="number" min="0" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.salary_min" />
                        </div>
                        <div>
                            <InputLabel for="salary_max" value="Salary max" />
                            <TextInput id="salary_max" v-model.number="form.salary_max" type="number" min="0" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.salary_max" />
                        </div>
                        <div>
                            <InputLabel for="currency" value="Currency" />
                            <TextInput id="currency" v-model="form.currency" maxlength="3" class="mt-1 block w-full uppercase" />
                            <InputError class="mt-2" :message="form.errors.currency" />
                        </div>
                        <div>
                            <InputLabel for="closes_at" value="Closes on" />
                            <TextInput id="closes_at" v-model="form.closes_at" type="date" class="mt-1 block w-full" />
                            <InputError class="mt-2" :message="form.errors.closes_at" />
                        </div>
                    </div>
                    <div>
                        <InputLabel value="Skills" />
                        <div class="mt-2 flex flex-wrap gap-2">
                            <button
                                v-for="skill in skills"
                                :key="skill.id"
                                type="button"
                                class="rounded-full border px-3 py-1 text-sm"
                                :class="hasSkill(skill.id) ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : 'border-gray-300 text-gray-600'"
                                @click="toggleSkill(skill.id)"
                            >
                                {{ skill.name }}
                            </button>
                        </div>
                        <div v-if="form.skills.length" class="mt-3 space-y-1 text-sm">
                            <label v-for="s in form.skills" :key="s.id" class="flex items-center gap-2">
                                <input v-model="s.is_required" type="checkbox" class="rounded border-gray-300" />
                                {{ skillName(s.id) }} is required
                            </label>
                        </div>
                    </div>
                    <div>
                        <InputLabel for="status" value="Status" />
                        <select id="status" v-model="form.status" class="mt-1 block w-48 rounded-md border-gray-300 shadow-sm">
                            <option v-for="s in statuses" :key="s" :value="s">{{ s }}</option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.status" />
                    </div>
                    <div class="flex items-center gap-4">
                        <PrimaryButton :disabled="form.processing">{{ o ? 'Save changes' : 'Create opportunity' }}</PrimaryButton>
                        <Link :href="route('employer.opportunities.index')" class="text-sm text-gray-600 underline">Cancel</Link>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
