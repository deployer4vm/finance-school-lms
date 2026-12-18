# Contributing to Synapse Authentication Module

Thank you for considering contributing to the Synapse Authentication Module! This document provides guidelines and instructions for contributing.

## Table of Contents

- [Code of Conduct](#code-of-conduct)
- [Getting Started](#getting-started)
- [Development Setup](#development-setup)
- [Making Changes](#making-changes)
- [Testing](#testing)
- [Code Style](#code-style)
- [Submitting Changes](#submitting-changes)
- [Reporting Bugs](#reporting-bugs)
- [Feature Requests](#feature-requests)

## Code of Conduct

### Our Pledge

We pledge to make participation in our project a harassment-free experience for everyone, regardless of age, body size, disability, ethnicity, gender identity and expression, level of experience, nationality, personal appearance, race, religion, or sexual identity and orientation.

### Our Standards

**Positive behavior includes:**
- Using welcoming and inclusive language
- Being respectful of differing viewpoints
- Gracefully accepting constructive criticism
- Focusing on what is best for the community
- Showing empathy towards other community members

**Unacceptable behavior includes:**
- Harassment, trolling, or insulting/derogatory comments
- Public or private harassment
- Publishing others' private information
- Other conduct which could reasonably be considered inappropriate

## Getting Started

### Prerequisites

Before contributing, ensure you have:

- PHP 8.5 or higher
- Composer 2.x
- Laravel 13 knowledge
- Livewire 4 experience
- Git installed and configured
- A GitHub account

### Finding Issues to Work On

1. Check the [issue tracker](https://github.com/vm-engine/synapps-auth/issues)
2. Look for issues labeled `good first issue` or `help wanted`
3. Comment on the issue to let others know you're working on it
4. Wait for maintainer confirmation before starting major work

## Development Setup

### 1. Fork and Clone

```bash
# Fork the repository on GitHub
# Then clone your fork
git clone https://github.com/YOUR_USERNAME/synapps-auth.git
cd synapps-auth
```

### 2. Install Dependencies

```bash
# Install PHP dependencies
composer install

# Install Node dependencies (if any)
npm install
```

### 3. Set Up Test Environment

```bash
# Copy the test environment file
cp .env.testing.example .env.testing

# Run migrations for testing
php artisan migrate --env=testing
```

### 4. Create a Branch

```bash
# Create a feature branch
git checkout -b feature/your-feature-name

# Or a bugfix branch
git checkout -b fix/bug-description
```

## Making Changes

### Branch Naming Convention

- **Features:** `feature/short-description`
- **Bug Fixes:** `fix/bug-description`
- **Documentation:** `docs/what-you-changed`
- **Refactoring:** `refactor/what-you-refactored`
- **Performance:** `perf/what-you-improved`

### Commit Messages

Follow the [Conventional Commits](https://www.conventionalcommits.org/) specification:

```
<type>[optional scope]: <description>

[optional body]

[optional footer]
```

**Types:**
- `feat`: New feature
- `fix`: Bug fix
- `docs`: Documentation changes
- `style`: Code style changes (formatting, etc.)
- `refactor`: Code refactoring
- `perf`: Performance improvements
- `test`: Adding or updating tests
- `chore`: Maintenance tasks

**Examples:**

```bash
# Good
git commit -m "feat(auth): add OAuth2 login support"
git commit -m "fix(2fa): resolve OTP expiry issue"
git commit -m "docs: update installation guide"

# Bad
git commit -m "fixed stuff"
git commit -m "WIP"
git commit -m "updates"
```

### Code Organization

**Follow these principles:**

1. **Single Responsibility** - Each class should have one responsibility
2. **DRY (Don't Repeat Yourself)** - Avoid code duplication
3. **SOLID Principles** - Follow SOLID design principles
4. **Laravel Conventions** - Follow Laravel best practices
5. **Synapse Patterns** - Follow existing Synapse patterns

**Directory structure:**

```
src/
├── Console/          # Artisan commands
├── Events/           # Event classes
├── Exceptions/       # Custom exceptions
├── Facades/          # Facade classes
├── Guards/           # Custom auth guards
├── Helpers/          # Helper functions
├── Http/
│   ├── Controllers/  # Controllers
│   └── Middleware/   # Middleware
├── Livewire/         # Livewire components
├── Models/           # Eloquent models
├── Notifications/    # Notification classes
├── Policies/         # Authorization policies (future)
└── Services/         # Business logic services
```

## Testing

### Running Tests

```bash
# Run all tests
composer test

# Run specific test suite
./vendor/bin/pest tests/Feature
./vendor/bin/pest tests/Unit
./vendor/bin/pest tests/Browser

# Run specific test file
./vendor/bin/pest tests/Feature/AuthenticationTest.php

# Run with coverage
./vendor/bin/pest --coverage

# Run with filter
./vendor/bin/pest --filter=test_user_can_login
```

### Writing Tests

**Every change must include tests:**

1. **Feature tests** for new features
2. **Unit tests** for services and utilities
3. **Browser tests** for UI interactions

**Test naming convention:**

```php
// Good
test('user can login with valid credentials', function () {
    // ...
});

test('login fails with invalid password', function () {
    // ...
});

// Bad
test('it works', function () {
    // ...
});
```

**Test structure:**

```php
test('descriptive test name', function () {
    // Arrange - Set up test data
    $user = User::factory()->create([
        'email' => 'test@example.com',
        'password' => bcrypt('password'),
    ]);

    // Act - Perform the action
    $response = $this->post('/login', [
        'email' => 'test@example.com',
        'password' => 'password',
    ]);

    // Assert - Verify the outcome
    $response->assertRedirect('/dashboard');
    $this->assertAuthenticated();
});
```

**Use factories and seeders:**

```php
// Good
$user = User::factory()->create();
$role = Role::factory()->create(['slug' => 'admin']);

// Avoid
$user = new User();
$user->name = 'Test User';
// ... manual setup
```

### Test Coverage

- Aim for **80%+ code coverage**
- Critical paths require **100% coverage**:
  - Authentication flows
  - Permission checks
  - Security features
  - Role management

## Code Style

### PHP Code Style

We use [Laravel Pint](https://laravel.com/docs/pint) for code formatting.

```bash
# Format all files
./vendor/bin/pint

# Check without fixing
./vendor/bin/pint --test

# Format specific directory
./vendor/bin/pint src/Services
```

**Key style points:**

1. **Type hints** - Always use type hints
   ```php
   // Good
   public function create(array $data): User
   {
       // ...
   }

   // Bad
   public function create($data)
   {
       // ...
   }
   ```

2. **Property promotion** - Use constructor property promotion
   ```php
   // Good
   public function __construct(
       public AuthService $authService,
       public AclService $aclService,
   ) {}

   // Bad
   private $authService;

   public function __construct(AuthService $authService)
   {
       $this->authService = $authService;
   }
   ```

3. **Return types** - Always declare return types
   ```php
   // Good
   public function check(): bool
   {
       return true;
   }

   // Bad
   public function check()
   {
       return true;
   }
   ```

4. **Docblocks** - Use only when adding value
   ```php
   // Good (adds value)
   /**
    * Check if user has permission.
    *
    * @param  string  $module  The module slug
    * @param  string  $feature  The feature slug
    * @param  string  $action  create|read|update|delete
    * @return bool
    */
   public function check(string $module, string $feature, string $action): bool
   {
       // ...
   }

   // Bad (redundant)
   /**
    * Get the user
    *
    * @return User
    */
   public function getUser(): User
   {
       // ...
   }
   ```

### Blade Templates

```blade
{{-- Good --}}
<div class="flex items-center gap-4">
    @canAccess('blog.posts', 'create')
        <button type="button" wire:click="create">
            Create Post
        </button>
    @endCanAccess
</div>

{{-- Bad --}}
<div class="flex items-center gap-4">
@canAccess('blog.posts', 'create')
<button type="button" wire:click="create">Create Post</button>
@endCanAccess
</div>
```

### JavaScript/TypeScript

- Use 2 spaces for indentation
- Use single quotes for strings
- Include trailing commas
- Use const/let (no var)

## Submitting Changes

### Pull Request Process

1. **Update your branch**
   ```bash
   git fetch upstream
   git rebase upstream/main
   ```

2. **Run tests and code style checks**
   ```bash
   composer test
   ./vendor/bin/pint
   ```

3. **Push to your fork**
   ```bash
   git push origin feature/your-feature-name
   ```

4. **Create Pull Request**
   - Go to GitHub and create a PR
   - Fill out the PR template completely
   - Link related issues
   - Add screenshots for UI changes

### Pull Request Template

```markdown
## Description
Brief description of changes

## Type of Change
- [ ] Bug fix
- [ ] New feature
- [ ] Breaking change
- [ ] Documentation update

## Related Issues
Fixes #123

## Testing
- [ ] All existing tests pass
- [ ] New tests added for new functionality
- [ ] Manual testing completed

## Screenshots (if applicable)
[Add screenshots here]

## Checklist
- [ ] Code follows project style guidelines
- [ ] Self-review completed
- [ ] Comments added for complex code
- [ ] Documentation updated
- [ ] No new warnings generated
- [ ] Tests added and passing
```

### Review Process

1. Maintainer reviews PR
2. Automated tests run
3. Code style checks run
4. Feedback provided if changes needed
5. Approved and merged when ready

## Reporting Bugs

### Before Reporting

1. Check [existing issues](https://github.com/vm-engine/synapps-auth/issues)
2. Verify on latest version
3. Check [documentation](docs/)
4. Try to reproduce consistently

### Bug Report Template

```markdown
**Describe the bug**
A clear description of the bug

**To Reproduce**
1. Go to '...'
2. Click on '...'
3. See error

**Expected behavior**
What you expected to happen

**Actual behavior**
What actually happened

**Screenshots**
If applicable, add screenshots

**Environment:**
- PHP version: [e.g. 8.5]
- Laravel version: [e.g. 12.0]
- Package version: [e.g. 1.0.0]
- Database: [e.g. MySQL 8.0]

**Additional context**
Any other relevant information
```

## Feature Requests

### Before Requesting

1. Check if feature already exists
2. Search existing feature requests
3. Consider if it fits project scope

### Feature Request Template

```markdown
**Is your feature request related to a problem?**
A clear description of the problem

**Describe the solution you'd like**
A clear description of what you want

**Describe alternatives you've considered**
Alternative solutions or features

**Additional context**
Any other relevant information

**Are you willing to implement this?**
- [ ] Yes, I can implement this
- [ ] No, but I can help with testing
- [ ] No, just suggesting
```

## Development Guidelines

### Security Considerations

- Never commit sensitive data
- Always validate user input
- Use parameterized queries
- Implement CSRF protection
- Hash passwords with bcrypt
- Sanitize output

### Performance

- Use eager loading to avoid N+1 queries
- Cache permission checks when appropriate
- Use database indexes
- Optimize queries
- Profile before optimizing

### Documentation

- Update README for new features
- Add docblocks for public methods
- Update API documentation
- Include usage examples
- Add inline comments for complex logic

## Getting Help

- **Documentation:** [docs/](docs/)
- **Discussions:** [GitHub Discussions](https://github.com/vm-engine/synapps-auth/discussions)
- **Discord:** [VM Engine Discord](https://discord.gg/vm-engine)
- **Email:** support@vm-engine.com

## Recognition

Contributors will be:
- Listed in [CONTRIBUTORS.md](CONTRIBUTORS.md)
- Mentioned in release notes
- Given credit in documentation

Thank you for contributing to Synapse Authentication Module! 🚀
