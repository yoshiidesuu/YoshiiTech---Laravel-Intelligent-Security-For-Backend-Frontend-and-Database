# Contributing to Enterprise Security System

First off, thank you for considering contributing to this project! It's people like you that make this such a great tool.

## Code of Conduct

This project and everyone participating in it is governed by our Code of Conduct. By participating, you are expected to uphold this code.

## How Can I Contribute?

### Reporting Bugs 🐛

Before creating bug reports, please check the issue list as you might find out that you don't need to create one. When you are creating a bug report, please include as many details as possible:

- **Use a clear and descriptive title**
- **Describe the exact steps which reproduce the problem**
- **Provide specific examples to demonstrate the steps**
- **Describe the behavior you observed**
- **Explain which behavior you expected to see instead and why**
- **Include screenshots and animated GIFs if possible**

### Suggesting Enhancements 💡

Enhancement suggestions are tracked as GitHub issues. When creating an enhancement suggestion, please include:

- **Use a clear and descriptive title**
- **Provide a step-by-step description of the suggested enhancement**
- **Provide specific examples to demonstrate the steps**
- **Describe the current behavior and the expected improvement**
- **Explain why this enhancement would be useful**

### Pull Requests 🔄

- Fill in the required template
- Follow the Python/JavaScript styleguides
- Include appropriate test cases
- End all files with a newline

## Development Setup

```bash
# 1. Fork and clone the repository
git clone https://github.com/YOUR_USERNAME/enterprise-security-system.git
cd enterprise-security-system

# 2. Create a branch for your contribution
git checkout -b feature/your-feature-name

# 3. Install dependencies
composer install
npm install

# 4. Make your changes
# ... edit files ...

# 5. Run tests
php artisan test

# 6. Commit your changes
git add .
git commit -m "feat: add your feature description"

# 7. Push and create a pull request
git push origin feature/your-feature-name
```

## Styleguides

### PHP Code Style

We follow PSR-12 standards. Please ensure your PHP code follows these conventions:

```php
<?php

namespace App\Services;

class MyService
{
    public function publicMethod()
    {
        // Your code here
    }

    private function privateMethod()
    {
        // Your code here
    }
}
```

### TypeScript Code Style

We follow strict TypeScript conventions:

```typescript
// Use explicit types
const myFunction = (name: string, age: number): string => {
  return `${name} is ${age} years old`;
};

// Use interfaces for object types
interface User {
  name: string;
  email: string;
  age: number;
}

// Use proper naming conventions
const useMyHook = () => {
  // Hook implementation
};
```

### Commit Messages

- Use the present tense ("add feature" not "added feature")
- Use the imperative mood ("move cursor to..." not "moves cursor to...")
- Limit the first line to 72 characters or less
- Reference issues and pull requests liberally after the first line

Examples:
```
feat: add threat detection for SQL injection
fix: correct IP blocking logic in middleware
docs: update security guidelines
test: add tests for ThreatDetectionEngine
chore: update dependencies
```

## Testing

Please ensure all tests pass:

```bash
# Run all tests
php artisan test

# Run specific test
php artisan test tests/Feature/IntelligentThreatDetectionTest.php

# Run with coverage
php artisan test --coverage
```

We aim to maintain high code coverage. Please add tests for any new features.

## Security Issues

**Please do not open public issues for security vulnerabilities.**

Instead, email [jomarirebadulla@gmail.com](mailto:jomarirebadulla@gmail.com) with:
- Description of the vulnerability
- Steps to reproduce
- Potential impact
- Suggested fix (if any)

## License

By contributing to this project, you agree that your contributions will be licensed under its MIT License.

## Questions?

Feel free to email [jomarirebadulla@gmail.com](mailto:jomarirebadulla@gmail.com) or create an issue with your question.

---

**Thank you for contributing!** 🎉
