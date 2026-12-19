@extends('core::layouts.admin')

@section('title', __('menus::menus.edit_title'))
@section('page_id', 'menusEditPage')

@section('content')
  <x-core::ui.page-header
    :title="$menu->name"
    :subtitle="__('menus::menus.edit_subtitle')"
  >
    <x-slot:actions>
      <x-core::ui.button
        :href="route('menus.builder', $menu)"
        variant="primary"
        size="sm"
        icon="bi-diagram-3"
        :label="__('menus::menus.actions.builder')"
      />
      <x-core::ui.button
        :href="route('menus.index')"
        variant="light-subtle-border"
        size="sm"
        icon="bi-arrow-right"
        :icon-flip="true"
        :label="__('menus::menus.back_to_list')"
      />
    </x-slot:actions>
  </x-core::ui.page-header>

  <x-core::ui.card :title="__('menus::menus.sections.basic')" icon="bi-sliders">
      <form method="POST" action="{{ route('menus.update', $menu) }}" autocomplete="off" @validateRequest(\Gamino\Panel\Modules\Menus\Http\Requests\UpdateMenuRequest::class)>
        @csrf
        @method('PUT')

        <div class="row g-3">
          <div class="col-12 col-md-6">
            <x-core::form.input
              name="name"
              id="menuName"
              :label="__('menus::menus.fields.name')"
              :value="old('name', $menu->name)"
              icon="bi-type"
              wrapper-class="mb-0"
            />
          </div>

          <div class="col-12 col-md-6">
            <x-core::form.input
              name="slug"
              id="menuSlug"
              :label="__('menus::menus.fields.slug')"
              :value="old('slug', $menu->slug)"
              :hint="__('menus::menus.hints.slug')"
              icon="bi-link-45deg"
              :ltr="true"
              wrapper-class="mb-0"
            />
          </div>

          <div class="col-12 col-md-6">
            <x-core::form.select
              name="location"
              id="menuLocation"
              :label="__('menus::menus.fields.location')"
              :options="$locations"
              :selected="old('location', $menu->location)"
              :placeholder="__('menus::menus.placeholders.location')"
              :enhanced="true"
              :clearable="true"
              wrapper-class="mb-0"
            />
          </div>

          <div class="col-12 col-md-6 d-flex align-items-center pt-md-4">
            <x-core::form.checkbox
              name="is_active"
              id="menuIsActive"
              :label="__('menus::menus.status.active')"
              :checked="old('is_active', $menu->is_active)"
              :switch="true"
              wrapper-class="mb-0"
            />
          </div>

          <div class="col-12">
            <x-core::form.textarea
              name="description"
              id="menuDescription"
              :label="__('menus::menus.fields.description')"
              :value="old('description', $menu->description)"
              rows="3"
              wrapper-class="mb-0"
            />
          </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
          <x-core::ui.button
            :href="route('menus.index')"
            variant="light-subtle-border"
            :label="__('menus::menus.actions.cancel')"
          />
          <x-core::ui.button
            type="submit"
            variant="primary"
            icon="bi-check2-circle"
            :label="__('menus::menus.actions.update')"
          />
        </div>
      </form>
  </x-core::ui.card>
@endsection
