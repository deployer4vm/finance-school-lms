@props(['itemKey'])

<i
    class="ph ph-caret-down menu-item-arrow lg:text-xl!"
    :class="[
        isOpen ? 'menu-item-arrow-active' : 'menu-item-arrow-inactive',
        sidebarToggle ? 'hidden' : ''
    ]"
></i>
