# SynApps Auth Package Extensibility System

## Overview

Design and implement a comprehensive extensibility system for the synapps-auth package that allows users to extend the authentication system without modifying core package files. The system will support adding custom fields, forms, validation rules, business logic, and related tables through Synapse modules.

## Requirements Summary

- **Full customization**: Database fields, forms, validation, business logic, component overrides
- **Module-based**: Extensions defined in Synapse modules (not config files)
- **Upgrade-safe**: Minimal breaking changes during package updates
- **Use cases**: Profile fields, user types, custom validation, lifecycle hooks, organizational structures

## Architecture Overview

The extensibility system uses a 5-layer architecture:

```
┌─────────────────────────────────────────────────────┐
│ 1. Extension Manager (Central Registry)            │
│    - Singleton service managing all extensions      │
└─────────────────────────────────────────────────────┘
                     ↓
┌──────────────┬──────────────┬──────────────┬────────────────┐
│ 2. Database  │ 3. Form      │ 4. Events    │ 5. Services    │
│    Extension │    Extension │    System    │    Extension   │
└──────────────┴──────────────┴──────────────┴────────────────┘
       ↓              ↓              ↓              ↓
Model Traits    View Hooks     Event Listeners   Macros/Mixins
```

### Design Principles

- Zero modifications to package core files (except adding new extension infrastructure)
- Uses Laravel native features: service container, events, macros, traits
- Lazy loading to minimize performance impact
- Self-documenting through facades and fluent API
- Fully testable

## Implementation Plan

### Phase 1: Core Extension Infrastructure

#### 1.1 Create ExtensionManager Service

**File**: `src/Services/ExtensionManager.php`

A singleton service that manages all extension registrations:

```php
namespace VmEngine\SynAuth\Services;

class ExtensionManager
{
    protected array $fields = [];           // Custom field definitions
    protected array $formHooks = [];        // Form rendering hooks
    protected array $validationRules = []; // Validation extensions
    protected array $modelTraits = [];     // Dynamic model traits
    protected array $componentOverrides = []; // Component replacements

    // Registration methods
    public function registerField(string $name, array $config): void
    public function registerFormHook(string $formClass, Closure $callback): void
    public function registerValidation(string $formClass, array $rules): void
    public function registerModelTrait(string $trait): void
    public function overrideComponent(string $original, string $replacement): void

    // Getter methods
    public function getFields(): Collection
    public function getFillableFields(): array
    public function getFieldCasts(): array
    public function getHiddenFields(): array
    public function getFormHooks(string $formClass): array
    public function getValidationRules(string $formClass): array
    public function getModelTraits(): array
    public function getComponentOverride(string $original): ?string
}
```

**Field Configuration Schema**:
```php
[
    'type' => 'string|text|integer|foreignId|boolean|json',
    'length' => null,        // For string types
    'nullable' => true,
    'default' => null,
    'fillable' => true,      // Add to $fillable array
    'hidden' => false,       // Add to $hidden array
    'cast' => null,          // Laravel cast type
]
```

#### 1.2 Create Facade

**File**: `src/Facades/SynAuthExtension.php`

```php
namespace VmEngine\SynAuth\Facades;

use Illuminate\Support\Facades\Facade;

class SynAuthExtension extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'synauth.extension';
    }
}
```

#### 1.3 Register Services

**Update**: `src/SynAuthServiceProvider.php`

In `register()` method:
```php
$this->app->singleton('synauth.extension', function () {
    return new \VmEngine\SynAuth\Services\ExtensionManager();
});

$this->app->singleton(\VmEngine\SynAuth\Services\ComponentResolver::class);
```

---

### Phase 2: Database Extension System

#### 2.1 Create HasExtensibleFields Trait

**File**: `src/Traits/HasExtensibleFields.php`

Automatically merges extension fields into User model:

```php
namespace VmEngine\SynAuth\Traits;

trait HasExtensibleFields
{
    protected function initializeHasExtensibleFields(): void
    {
        // Merge fillable fields from extensions
        $this->fillable = array_merge(
            $this->fillable,
            SynAuthExtension::getFillableFields()
        );

        // Merge hidden fields
        $this->hidden = array_merge(
            $this->hidden,
            SynAuthExtension::getHiddenFields()
        );
    }

    protected function casts(): array
    {
        return array_merge(
            parent::casts(),
            SynAuthExtension::getFieldCasts()
        );
    }
}
```

#### 2.2 Create LoadsExtensionTraits Trait

**File**: `src/Traits/LoadsExtensionTraits.php`

Dynamically loads traits registered by modules:

```php
namespace VmEngine\SynAuth\Traits;

trait LoadsExtensionTraits
{
    protected static function bootLoadsExtensionTraits(): void
    {
        foreach (SynAuthExtension::getModelTraits() as $trait) {
            if (method_exists(static::class, $method = 'boot'.class_basename($trait))) {
                forward_static_call([static::class, $method]);
            }
        }
    }
}
```

#### 2.3 Update User Model

**Update**: `src/Models/User.php`

Add traits:
```php
use VmEngine\SynAuth\Traits\{HasExtensibleFields, LoadsExtensionTraits};

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, WithDeleteToken;
    use HasExtensibleFields;      // Add this - handles dynamic fields (fillable, hidden, casts)
    use LoadsExtensionTraits;     // Add this - boots registered traits (see limitations below)

    // Rest of model unchanged
}
```

**Important Note on LoadsExtensionTraits:**

The `LoadsExtensionTraits` trait has limitations because PHP doesn't support adding traits dynamically at runtime. While it attempts to call boot methods on registered traits, the trait methods won't actually be available on the User model unless the trait is physically in the `use` statement.

**For complex extensions (relationships, methods, custom behavior), use Model Extension instead:**

```php
// In your module: src/Models/User.php
namespace SynApps\Modules\HR\Models;

use VmEngine\SynAuth\Models\User as BaseUser;
use SynApps\Modules\HR\Traits\HasDepartment;

class User extends BaseUser
{
    use HasDepartment; // Now trait methods work normally!

    // Add module-specific methods
    public function getFullAddressAttribute()
    {
        return "{$this->address}, {$this->city}";
    }
}
```

Then configure Laravel to use your extended model:

```php
// In your module's service provider
public function register(): void
{
    config([
        'auth.providers.users.model' => \SynApps\Modules\HR\Models\User::class,
    ]);
}
```

**When to use each approach:**

| Approach | Use Case | Example |
|----------|----------|---------|
| **ExtensionManager fields** | Simple database columns | phone, bio, department_id |
| **Model Extension** | Relationships, methods, traits | department(), getFullName(), HasDepartment trait |
| **Hybrid** | Both simple fields AND complex logic | Register fields + extend model |

**Benefits of Model Extension:**
- ✅ Full trait support with normal `use` statement
- ✅ Type safety and IDE autocomplete
- ✅ Clean OOP inheritance pattern
- ✅ Can add relationships, accessors, mutators
- ✅ No magic - standard Laravel code

**Limitation:**
- Only one extended User model can be active at a time
- If multiple modules extend User, they must chain (ModuleB extends ModuleA's User)

#### 2.4 Migration Strategy

Users create migrations in their modules:

```php
// Example: synapps/modules/hr/database/migrations/*_add_hr_fields.php

Schema::table('users', function (Blueprint $table) {
    $table->string('phone', 20)->nullable()->after('email');
    $table->foreignId('department_id')->nullable()
        ->constrained('departments')->onDelete('set null');
    $table->foreignId('position_id')->nullable()
        ->constrained('positions')->onDelete('set null');
    $table->text('bio')->nullable();
});
```

---

### Phase 3: Form Extension System

#### 3.1 Create HasExtensibleProperties Trait

**File**: `src/Traits/HasExtensibleProperties.php`

Allows Livewire components to handle dynamic properties:

```php
namespace VmEngine\SynAuth\Traits;

trait HasExtensibleProperties
{
    protected array $extensionData = [];

    public function __get($property)
    {
        if (SynAuthExtension::hasField($property)) {
            return $this->extensionData[$property] ?? null;
        }
        return parent::__get($property);
    }

    public function __set($property, $value)
    {
        if (SynAuthExtension::hasField($property)) {
            $this->extensionData[$property] = $value;
            return;
        }
        parent::__set($property, $value);
    }

    protected function loadExtensionData($model): void
    {
        foreach (SynAuthExtension::getFields() as $field => $config) {
            if (isset($model->{$field})) {
                $this->extensionData[$field] = $model->{$field};
            }
        }
    }

    protected function getExtensionData(): array
    {
        return collect($this->extensionData)
            ->filter(fn($value, $key) => SynAuthExtension::hasField($key))
            ->toArray();
    }
}
```

#### 3.2 Update Livewire Components

**Update**: `src/Livewire/Backend/UserForm.php`

Add trait and integrate extension data:

```php
use VmEngine\SynAuth\Traits\HasExtensibleProperties;

class UserForm extends Component
{
    use HasExtensibleProperties; // Add this

    public function mount(?int $userId = null): void
    {
        // ... existing mount logic

        if ($userId && $this->user) {
            // ... existing user loading

            $this->loadExtensionData($this->user); // Add this
        }
    }

    public function rules()
    {
        $rules = [
            // ... existing core rules
        ];

        // Merge extension rules
        return array_merge($rules, SynAuthExtension::getValidationRules(static::class));
    }

    public function save(UserService $userService): void
    {
        $this->validate();

        $data = [
            'name' => $this->name,
            'email' => $this->email,
            // ... other core fields
        ];

        // Merge extension data
        $data = array_merge($data, $this->getExtensionData());

        // ... rest of save logic
    }
}
```

**Also update**:
- `src/Livewire/Register.php`
- `src/Livewire/Profile/EditProfile.php`

#### 3.3 Update Form Views

**Update**: `resources/views/livewire/backend/user-form.blade.php`

Add extension point after core fields:

```blade
<form wire:submit="save">
    {{-- Core fields --}}
    <x-synapse-input wire:model="name" label="{{ __('synauth::users.name') }}" required />
    {{-- ... other core fields ... --}}

    {{-- Extension Point --}}
    @php
        $hooks = \VmEngine\SynAuth\Facades\SynAuthExtension::getFormHooks(static::class);
    @endphp

    @if(count($hooks) > 0)
        <div class="mt-6 pt-6 border-t border-gray-200 space-y-4">
            @foreach($hooks as $hook)
                {!! $hook($this) !!}
            @endforeach
        </div>
    @endif

    {{-- Actions --}}
    <div class="fixed-actions">
        <button type="submit">Save</button>
    </div>
</form>
```

**Also update**:
- `resources/views/livewire/register.blade.php`
- `resources/views/livewire/profile/edit-profile.blade.php`

---

### Phase 4: Event System

#### 4.1 Create Lifecycle Events

**Files to create**:
- `src/Events/UserCreating.php`
- `src/Events/UserCreated.php`
- `src/Events/UserUpdating.php`
- `src/Events/UserUpdated.php`
- `src/Events/UserDeleting.php`
- `src/Events/UserDeleted.php`
- `src/Events/ProfileUpdating.php`
- `src/Events/ProfileUpdated.php`

**Example**: `src/Events/UserCreating.php`

```php
namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;

class UserCreating
{
    use Dispatchable;

    public array $data; // Modifiable by reference

    public function __construct(array &$data)
    {
        $this->data = &$data;
    }
}
```

**Example**: `src/Events/UserUpdating.php`

```php
namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VmEngine\SynAuth\Models\User;

class UserUpdating
{
    use Dispatchable;

    public User $user;
    public array $data;

    public function __construct(User $user, array &$data)
    {
        $this->user = $user;
        $this->data = &$data;
    }
}
```

#### 4.2 Update Services to Dispatch Events

**Update**: `src/Services/UserService.php`

Add event dispatching:

```php
use VmEngine\SynAuth\Events\{UserCreating, UserCreated, UserUpdating, UserUpdated, UserDeleting, UserDeleted};

public function create(array $data): User
{
    event(new UserCreating($data)); // Allow modifications

    // Hash password
    $data['password'] = Hash::make($data['password']);

    // Create user
    $user = User::create([...]);

    // Sync roles
    if (isset($data['roles'])) {
        $user->roles()->sync($data['roles']);
    }

    // ... rest of creation logic

    event(new UserCreated($user));

    return $user;
}

public function update(User $user, array $data): User
{
    event(new UserUpdating($user, $data));

    // ... existing update logic

    event(new UserUpdated($user));

    return $user;
}

public function delete(User $user): bool
{
    event(new UserDeleting($user));

    // ... existing delete logic

    event(new UserDeleted($user));

    return $success;
}
```

**Also update**: `src/Services/AuthService.php` for profile events

---

### Phase 5: Service Extension System

#### 5.1 Add Macroable Trait to Services

**Update**: `src/Services/UserService.php`

```php
use Illuminate\Support\Traits\Macroable;

class UserService
{
    use Macroable; // Add this

    // Rest of service unchanged
}
```

**Also update**:
- `src/Services/AuthService.php`
- `src/Services/RoleService.php`
- `src/Services/TwoFactorService.php`

This allows modules to extend services:

```php
// In module service provider
UserService::mixin(new class {
    public function byDepartment()
    {
        return function(int $departmentId) {
            return User::where('department_id', $departmentId)->get();
        };
    }
});

// Usage
app(UserService::class)->byDepartment(5);
```

---

### Phase 6: Component Override System

#### 6.1 Create ComponentResolver Service

**File**: `src/Services/ComponentResolver.php`

```php
namespace VmEngine\SynAuth\Services;

class ComponentResolver
{
    protected array $overrides = [];

    public function override(string $original, string $replacement): void
    {
        $this->overrides[$original] = $replacement;
    }

    public function resolve(string $component): string
    {
        return $this->overrides[$component] ?? $component;
    }
}
```

#### 6.2 Update Livewire Component Registration

**Update**: `src/SynAuthServiceProvider.php`

In `registerLivewireComponents()` method:

```php
protected function registerLivewireComponents(): void
{
    $resolver = app(\VmEngine\SynAuth\Services\ComponentResolver::class);

    Livewire::component('synauth::backend.user-form',
        $resolver->resolve(UserForm::class)
    );

    Livewire::component('synauth::register',
        $resolver->resolve(Register::class)
    );

    // ... etc for all components
}
```

Modules can then override:

```php
// In module service provider
app(ComponentResolver::class)->override(
    \VmEngine\SynAuth\Livewire\Backend\UserForm::class,
    \SynApps\Modules\HR\Livewire\CustomUserForm::class
);
```

---

### Phase 7: Documentation & Examples

#### 7.1 Create Extension Guide

**File**: `docs/EXTENSIONS.md`

Document:
- Extension registration API
- Database field extensions
- Form hooks and validation
- Event system usage
- Service macros
- Component overrides
- Best practices
- Common patterns
- Upgrade compatibility notes

#### 7.2 Create Example Module

**Directory**: `docs/examples/hr-module/`

Complete working example showing:
- Department and Position models
- Custom migrations extending users table
- HasDepartment trait for User model
- Form hooks for all 3 main forms
- Custom validation rules
- Event listeners
- Service extensions
- Complete module structure

---

## Quick Start Guide

### Basic Extension Registration

Here's the minimal code to extend synapps-auth in your module:

```php
// In your module's service provider boot() method
use VmEngine\SynAuth\Facades\SynAuthExtension;
use VmEngine\SynAuth\Livewire\Backend\UserForm;

// 1. Register a custom field
SynAuthExtension::registerField('phone', [
    'type' => 'string',
    'fillable' => true,
]);

// 2. Register validation
SynAuthExtension::registerValidation(UserForm::class, [
    'phone' => 'nullable|string|max:20',
], [
    'phone.max' => 'Phone number cannot exceed 20 characters',
]);

// 3. Register form hook to display the field
SynAuthExtension::registerFormHook(UserForm::class, function($form) {
    return view('your-module::fields.phone', ['form' => $form]);
});
```

**That's it!** Your custom field will now:
- ✅ Be accepted in forms
- ✅ Be validated automatically
- ✅ Be saved to the database
- ✅ Display in the form

---

## Complete API Reference

### 1. Field Registration

**Method:** `SynAuthExtension::registerField(string $name, array $config)`

**Field Configuration Options:**

| Option | Type | Default | Description |
|--------|------|---------|-------------|
| `type` | string | `'string'` | Database column type (`string`, `text`, `integer`, `foreignId`, `boolean`, `json`) |
| `length` | int\|null | `null` | Max length for string types |
| `nullable` | bool | `true` | Allow null values |
| `default` | mixed | `null` | Default value |
| `fillable` | bool | `true` | Add to model's `$fillable` array |
| `hidden` | bool | `false` | Add to model's `$hidden` array (for sensitive data) |
| `cast` | string\|null | `null` | Laravel cast type (`integer`, `boolean`, `array`, `json`, etc.) |

**Examples:**

```php
// Simple text field
SynAuthExtension::registerField('bio', [
    'type' => 'text',
    'fillable' => true,
]);

// Foreign key
SynAuthExtension::registerField('department_id', [
    'type' => 'foreignId',
    'nullable' => true,
    'fillable' => true,
    'cast' => 'integer',
]);

// Boolean flag
SynAuthExtension::registerField('is_contractor', [
    'type' => 'boolean',
    'default' => false,
    'fillable' => true,
    'cast' => 'boolean',
]);

// Hidden sensitive field
SynAuthExtension::registerField('ssn', [
    'type' => 'string',
    'length' => 11,
    'fillable' => true,
    'hidden' => true, // Won't appear in JSON/arrays
]);
```

---

### 2. Validation Registration

**Method:** `SynAuthExtension::registerValidation(string $formClass, array $rules, array $messages = [])`

**Supported Form Classes:**
- `\VmEngine\SynAuth\Livewire\Backend\UserForm::class`
- `\VmEngine\SynAuth\Livewire\Register::class`
- `\VmEngine\SynAuth\Livewire\Profile\EditProfile::class`

**Examples:**

```php
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use VmEngine\SynAuth\Livewire\Register;

// Basic validation
SynAuthExtension::registerValidation(UserForm::class, [
    'phone' => 'nullable|string|max:20',
    'department_id' => 'required|exists:departments,id',
]);

// With custom messages
SynAuthExtension::registerValidation(UserForm::class, [
    'phone' => 'nullable|string|max:20',
], [
    'phone.max' => 'Phone number too long!',
]);

// Use translations
SynAuthExtension::registerValidation(UserForm::class, [
    'phone' => 'nullable|string|max:20',
], [
    'phone.max' => __('hr::validation.phone_max'),
]);

// Different rules for different forms
SynAuthExtension::registerValidation(Register::class, [
    'phone' => 'required|string|max:20', // Required on registration
]);

SynAuthExtension::registerValidation(UserForm::class, [
    'phone' => 'nullable|string|max:20', // Optional in admin form
]);
```

---

### 3. Form Hooks

**Method:** `SynAuthExtension::registerFormHook(string $formClass, Closure $callback)`

The callback receives the Livewire component instance and should return HTML.

Extension values live in the component's public `extensionData` array: bind fields as `wire:model="extensionData.<field>"`, and validation errors are keyed `extensionData.<field>`.

**Examples:**

```php
use VmEngine\SynAuth\Livewire\Backend\UserForm;

// Simple inline HTML
SynAuthExtension::registerFormHook(UserForm::class, function($form) {
    return '<div class="form-box">
        <label>Phone</label>
        <input wire:model="extensionData.phone" class="form-input" />
    </div>';
});

// Using a view
SynAuthExtension::registerFormHook(UserForm::class, function($form) {
    return view('hr::fields.user-fields', [
        'form' => $form,
        'departments' => \App\Models\Department::all(),
    ]);
});

// Conditional rendering
SynAuthExtension::registerFormHook(UserForm::class, function($form) {
    // Only show for non-dev users
    if ($form->user?->isDev()) {
        return '';
    }

    return view('hr::fields.user-fields', ['form' => $form]);
});

// Access component properties
SynAuthExtension::registerFormHook(UserForm::class, function($form) {
    $isEditing = $form->isEditMode;
    $userName = $form->name;

    return view('hr::fields.user-fields', compact('isEditing', 'userName'));
});
```

**View Example** (`resources/views/fields/user-fields.blade.php`):

```blade
<div class="space-y-4">
    <h3 class="text-lg font-semibold">HR Information</h3>

    {{-- Phone --}}
    <div class="form-box">
        <label for="phone">Phone Number</label>
        <input
            type="tel"
            class="form-input @error('extensionData.phone') has-error @enderror"
            wire:model="extensionData.phone"
            placeholder="Enter phone number"
        >
        @error('extensionData.phone')
            <p class="form-error-message">{{ $message }}</p>
        @enderror
    </div>

    {{-- Department --}}
    <div class="form-box">
        <label for="department_id">Department</label>
        <x-synapse-adv-select
            wire-model="department_id"
            :options="$departments->map(fn ($d) => ['value' => $d->id, 'label' => $d->name])->all()"
        />
        @error('department_id')
            <p class="form-error-message">{{ $message }}</p>
        @enderror
    </div>
</div>
```

---

### 4. Event System

**Available Events:**

| Event | When Fired | Data Access | Modifiable |
|-------|-----------|-------------|------------|
| `UserCreating` | Before user creation | `$event->data` | ✅ Yes (by reference) |
| `UserCreated` | After user created | `$event->user` | ❌ No |
| `UserUpdating` | Before user update | `$event->user`, `$event->data` | ✅ Yes (data only) |
| `UserUpdated` | After user updated | `$event->user` | ❌ No |
| `UserDeleting` | Before user deletion | `$event->user` | ❌ No |
| `UserDeleted` | After user deleted | `$event->user` | ❌ No |
| `ProfileUpdating` | Before profile update | `$event->user`, `$event->data` | ✅ Yes (data only) |
| `ProfileUpdated` | After profile updated | `$event->user` | ❌ No |

**Examples:**

```php
use Illuminate\Support\Facades\Event;
use VmEngine\SynAuth\Events\UserCreating;
use VmEngine\SynAuth\Events\UserUpdating;
use VmEngine\SynAuth\Events\UserCreated;

// Modify data before user creation
Event::listen(UserCreating::class, function($event) {
    // Set default department
    if (!isset($event->data['department_id'])) {
        $event->data['department_id'] = 1; // Default department
    }

    // Normalize phone number
    if (isset($event->data['phone'])) {
        $event->data['phone'] = preg_replace('/[^0-9]/', '', $event->data['phone']);
    }
});

// Modify data before user update
Event::listen(UserUpdating::class, function($event) {
    // Auto-uppercase job title
    if (isset($event->data['job_title'])) {
        $event->data['job_title'] = strtoupper($event->data['job_title']);
    }
});

// Perform actions after user creation
Event::listen(UserCreated::class, function($event) {
    // Send welcome email
    Mail::to($event->user)->send(new WelcomeEmail($event->user));

    // Create default settings
    UserSettings::create(['user_id' => $event->user->id]);

    // Log to external system
    Log::channel('audit')->info('User created', [
        'user_id' => $event->user->id,
        'email' => $event->user->email,
    ]);
});

// Prevent deletion of users with active orders
Event::listen(UserDeleting::class, function($event) {
    if ($event->user->orders()->where('status', 'active')->exists()) {
        throw new \Exception('Cannot delete user with active orders');
    }
});
```

---

### 5. Service Macros

Add custom methods to services using Laravel's Macroable trait.

**Available Services:**
- `\VmEngine\SynAuth\Services\UserService`
- `\VmEngine\SynAuth\Services\AuthService`
- `\VmEngine\SynAuth\Services\RoleService`
- `\VmEngine\SynAuth\Services\TwoFactorService`

**Examples:**

```php
use VmEngine\SynAuth\Services\UserService;
use VmEngine\SynAuth\Models\User;

// Add single method
UserService::macro('byDepartment', function(int $departmentId) {
    return User::where('department_id', $departmentId)->get();
});

// Add multiple methods via mixin
UserService::mixin(new class {
    public function byDepartment() {
        return function(int $departmentId) {
            return User::where('department_id', $departmentId)->get();
        };
    }

    public function byPosition() {
        return function(int $positionId) {
            return User::where('position_id', $positionId)->get();
        };
    }

    public function activeContractors() {
        return function() {
            return User::where('is_contractor', true)
                ->where('status', User::STATUS_ACTIVE)
                ->get();
        };
    }
});

// Usage
$hrService = app(UserService::class);
$salesTeam = $hrService->byDepartment(5);
$managers = $hrService->byPosition(10);
$contractors = $hrService->activeContractors();
```

---

### 6. Component Overrides

Replace entire Livewire components with custom implementations.

**Method:** `app(ComponentResolver::class)->override(string $original, string $replacement)`

**Examples:**

```php
use VmEngine\SynAuth\Services\ComponentResolver;
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use SynApps\Modules\HR\Livewire\CustomUserForm;

// Override UserForm with custom implementation
app(ComponentResolver::class)->override(
    UserForm::class,
    CustomUserForm::class
);

// Your CustomUserForm extends the original
namespace SynApps\Modules\HR\Livewire;

use VmEngine\SynAuth\Livewire\Backend\UserForm as BaseUserForm;

class CustomUserForm extends BaseUserForm
{
    // Add custom properties
    public int $salary = 0;
    public string $jobTitle = '';

    // Override mount
    public function mount(?int $userId = null): void
    {
        parent::mount($userId);

        // Load custom fields
        if ($this->user) {
            $this->salary = $this->user->salary;
            $this->jobTitle = $this->user->job_title;
        }
    }

    // Override save
    public function save(UserService $userService): void
    {
        // Custom validation
        $this->validate([
            'salary' => 'required|numeric|min:0',
            'jobTitle' => 'required|string|max:100',
        ]);

        // Call parent save
        parent::save($userService);

        // Save custom fields
        $this->user->update([
            'salary' => $this->salary,
            'job_title' => $this->jobTitle,
        ]);
    }
}
```

---

### 7. Model Traits (Advanced)

For complex extensions with relationships and custom methods, extend the User model.

**Create Extended User Model:**

```php
// synapps/modules/hr/src/Models/User.php
namespace SynApps\Modules\HR\Models;

use VmEngine\SynAuth\Models\User as BaseUser;
use SynApps\Modules\HR\Traits\HasDepartment;

class User extends BaseUser
{
    use HasDepartment;

    // Add custom casts
    protected function casts(): array
    {
        return array_merge(parent::casts(), [
            'hire_date' => 'datetime',
            'salary' => 'decimal:2',
        ]);
    }

    // Add custom accessors
    public function getFullNameAttribute(): string
    {
        return "{$this->name} ({$this->job_title})";
    }
}
```

**HasDepartment Trait:**

```php
namespace SynApps\Modules\HR\Traits;

trait HasDepartment
{
    public function department()
    {
        return $this->belongsTo(\SynApps\Modules\HR\Models\Department::class);
    }

    public function position()
    {
        return $this->belongsTo(\SynApps\Modules\HR\Models\Position::class);
    }
}
```

**Register Extended Model:**

```php
// In module service provider register() method
public function register(): void
{
    config([
        'auth.providers.users.model' => \SynApps\Modules\HR\Models\User::class,
    ]);
}
```

---

## Example Module Usage

Here's how a module would use the extensibility system:

### HRServiceProvider.php

```php
namespace SynApps\Modules\HR;

use Illuminate\Support\ServiceProvider;
use VmEngine\SynAuth\Facades\SynAuthExtension;
use VmEngine\SynAuth\Livewire\Backend\UserForm;
use VmEngine\SynAuth\Events\UserUpdating;

class HRServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // 1. Register database fields
        SynAuthExtension::registerField('phone', [
            'type' => 'string',
            'length' => 20,
            'nullable' => true,
            'fillable' => true,
        ]);

        SynAuthExtension::registerField('department_id', [
            'type' => 'foreignId',
            'nullable' => true,
            'fillable' => true,
            'cast' => 'integer',
        ]);

        SynAuthExtension::registerField('bio', [
            'type' => 'text',
            'nullable' => true,
            'fillable' => true,
        ]);

        // 2. Register model trait
        SynAuthExtension::registerModelTrait(
            \SynApps\Modules\HR\Traits\HasDepartment::class
        );

        // 3. Register form hooks
        SynAuthExtension::registerFormHook(UserForm::class, function($form) {
            return view('hr::fields.user-hr-fields', [
                'form' => $form,
                'departments' => \SynApps\Modules\HR\Models\Department::all(),
            ]);
        });

        // 4. Register validation
        SynAuthExtension::registerValidation(UserForm::class, [
            'phone' => 'nullable|string|max:20',
            'department_id' => 'nullable|exists:departments,id',
            'bio' => 'nullable|string|max:1000',
        ]);

        // 5. Register event listeners
        Event::listen(UserUpdating::class, function($event) {
            if (isset($event->data['phone'])) {
                // Normalize phone format
                $event->data['phone'] = preg_replace('/[^0-9]/', '', $event->data['phone']);
            }
        });

        // 6. Extend UserService
        \VmEngine\SynAuth\Services\UserService::mixin(new class {
            public function byDepartment()
            {
                return function(int $departmentId) {
                    return \VmEngine\SynAuth\Models\User::where('department_id', $departmentId)->get();
                };
            }
        });
    }
}
```

### Form View Example

**resources/views/fields/user-hr-fields.blade.php**:

```blade
<div class="space-y-4">
    <h3 class="text-lg font-semibold">HR Information</h3>

    <x-synapse-input
        wire:model="extensionData.phone"
        label="Phone Number"
        type="tel"
    />

    <x-synapse-adv-select
        wire-model="department_id"
        :options="$departments->map(fn ($d) => ['value' => $d->id, 'label' => $d->name])->all()"
    />

    <x-synapse-textarea
        wire:model="extensionData.bio"
        label="Bio"
    />
</div>
```

---

## Files to Create/Modify

### New Files (15 files)

**Core Infrastructure**:
1. `src/Services/ExtensionManager.php` - Central registry
2. `src/Services/ComponentResolver.php` - Component override system
3. `src/Facades/SynAuthExtension.php` - Facade for easy access
4. `src/Traits/HasExtensibleFields.php` - Model field extension
5. `src/Traits/LoadsExtensionTraits.php` - Dynamic trait loading
6. `src/Traits/HasExtensibleProperties.php` - Livewire property extension

**Events**:
7. `src/Events/UserCreating.php`
8. `src/Events/UserCreated.php`
9. `src/Events/UserUpdating.php`
10. `src/Events/UserUpdated.php`
11. `src/Events/UserDeleting.php`
12. `src/Events/UserDeleted.php`
13. `src/Events/ProfileUpdating.php`
14. `src/Events/ProfileUpdated.php`

**Documentation**:
15. `docs/EXTENSIONS.md` - Complete extension guide

### Files to Modify (10 files)

**Service Provider**:
1. `src/SynAuthServiceProvider.php` - Register extension services

**Models**:
2. `src/Models/User.php` - Add extensibility traits

**Services**:
3. `src/Services/UserService.php` - Add Macroable, dispatch events
4. `src/Services/AuthService.php` - Add Macroable, dispatch events
5. `src/Services/RoleService.php` - Add Macroable
6. `src/Services/TwoFactorService.php` - Add Macroable

**Livewire Components**:
7. `src/Livewire/Backend/UserForm.php` - Add extension support
8. `src/Livewire/Register.php` - Add extension support
9. `src/Livewire/Profile/EditProfile.php` - Add extension support

**Views**:
10. `resources/views/livewire/backend/user-form.blade.php` - Add hook points

Also update Register and EditProfile views.

---

## Testing Strategy

### Unit Tests

1. **ExtensionManager Tests**: Test field registration, retrieval, validation merging
2. **HasExtensibleFields Tests**: Test fillable/casts/hidden merging
3. **HasExtensibleProperties Tests**: Test dynamic property get/set
4. **Event Tests**: Verify events are dispatched with correct data

### Feature Tests

1. **Field Extension**: Create module, register field, verify it's saved
2. **Form Extension**: Register form hook, verify it renders
3. **Validation Extension**: Add rules, verify they're enforced
4. **Event Modification**: Listen to UserCreating, modify data, verify changes
5. **Service Extension**: Add macro, verify it's callable

### Browser Tests

1. **User Form with Extensions**: Fill extended fields, submit, verify saved
2. **Registration with Extensions**: Register with custom fields
3. **Profile Edit with Extensions**: Update extended profile fields

---

## Migration Path for Existing Users

### For New Installations
- No changes needed, everything works out of the box

### For Existing Custom Extensions
1. Move custom fields from direct User model modifications to module-based registration
2. Convert custom form modifications to form hooks
3. Convert direct service modifications to event listeners or macros
4. Update tests to use extension API

### Version Compatibility
- ExtensionManager API is stable (won't change methods)
- Events follow Laravel conventions (stable)
- Form hooks receive component instance (stable contract)
- Service macros use Laravel's Macroable (stable)

---

## Benefits of This Approach

1. **Zero Core Modifications**: Extensions don't touch package files
2. **Upgrade Safe**: New package versions won't break extensions
3. **Module-Based**: Follows Synapse architecture patterns
4. **Performance**: Lazy loading, minimal overhead
5. **Testable**: All extension points fully testable
6. **Discoverable**: Facade provides IntelliSense-friendly API
7. **Flexible**: Supports simple and complex use cases
8. **Laravel Native**: Uses established Laravel patterns

---

## Implementation Phases

### Phase 1 (Core Infrastructure)
- ExtensionManager service
- Facade
- Service provider registration
- **Time**: 2-3 hours

### Phase 2 (Database Extensions)
- HasExtensibleFields trait
- LoadsExtensionTraits trait
- Update User model
- **Time**: 2 hours

### Phase 3 (Form Extensions)
- HasExtensibleProperties trait
- Update UserForm component
- Update form views
- **Time**: 3-4 hours

### Phase 4 (Events)
- Create all event classes
- Update services to dispatch events
- **Time**: 2-3 hours

### Phase 5 (Service Extensions)
- Add Macroable to services
- ComponentResolver service
- **Time**: 1-2 hours

### Phase 6 (Documentation & Examples)
- Extension guide
- Example HR module
- **Time**: 3-4 hours

**Total estimated time**: 13-18 hours

---

## Next Steps

1. Review and approve this plan
2. Start with Phase 1 (core infrastructure)
3. Test with simple example module
4. Proceed through phases incrementally
5. Add comprehensive tests for each phase
6. Document as you go
7. Create example module demonstrating all features
