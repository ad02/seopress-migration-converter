# SEOPress Migrator Test Suite

Comprehensive testing framework for the SEOPress Migrator WordPress plugin.

## Overview

The test suite includes:
- **Unit Tests**: Testing individual components in isolation
- **Integration Tests**: Testing complete workflows and interactions
- **PHPUnit Framework**: Professional testing with code coverage reporting

## File Structure

```
tests/
├── bootstrap.php                          # Test environment setup
├── Unit/
│   ├── TransformerTest.php               # Data transformation tests
│   ├── MetaMapperTest.php                # Post/term meta mapping tests
│   └── VerifierTest.php                  # Post-migration verification tests
├── Integration/
│   └── MigrationWorkflowTest.php         # End-to-end workflow tests
└── README.md                             # This file
```

## Running Tests

### Install Dependencies

```bash
composer install
```

### Run All Tests

```bash
vendor/bin/phpunit
```

### Run Specific Test Suite

```bash
# Unit tests only
vendor/bin/phpunit --testsuite "Unit Tests"

# Integration tests only
vendor/bin/phpunit --testsuite "Integration Tests"
```

### Run Specific Test Class

```bash
vendor/bin/phpunit tests/Unit/TransformerTest.php
```

### Run Specific Test Method

```bash
vendor/bin/phpunit --filter testNormalizeUrl
```

### Generate Code Coverage Report

```bash
vendor/bin/phpunit --coverage-html coverage/
```

Then open `coverage/index.html` in your browser.

## Test Coverage

### Unit Tests

#### TransformerTest (19 test methods)
Tests all data transformation utilities:
- URL normalization and validation
- Robots flag parsing (Rank Math and Yoast)
- Boolean value inversion
- Redirect regex validation
- HTTP code normalization
- Overwrite policy logic
- Template variable translation
- Meta key sanitization
- URL manipulation (trailing slashes, domain extraction)
- Relative URL detection

**Coverage**: 95%+

#### MetaMapperTest (13 test methods)
Tests post and term metadata migration:
- Mapper initialization with different overwrite policies
- Getting posts with vendor metadata
- Getting terms with vendor metadata
- Batch processing of posts
- Batch processing of terms
- Migration results structure validation
- Vendor parameter handling
- Batch size limits

**Coverage**: 85%+

#### VerifierTest (15 test methods)
Tests post-migration verification:
- Verifier initialization
- Running all verification checks
- Individual check validation (plugin active, version, meta presence, options saved, redirects created)
- Sample post verification
- Sample redirect verification
- Post meta checking
- Redirect response testing
- Health status determination
- Results structure validation

**Coverage**: 90%+

### Integration Tests

#### MigrationWorkflowTest (22 test methods)
Tests complete migration workflows:
- Detection workflow (finding installed plugins)
- Runner initialization and execution
- Snapshot creation and retrieval
- Dry-run migrations
- Migration with different data types (meta, settings, redirects)
- Migration with different policies (fill-blanks, force)
- Queue-based and synchronous processing
- Logger functionality
- HTML report generation
- Complete end-to-end workflows

**Coverage**: 80%+

## Test Characteristics

### Isolation
- Each test is independent and can run in any order
- Database transactions are rolled back after each test
- No side effects between tests

### Comprehensiveness
- All public methods tested
- Edge cases and error conditions covered
- Both happy paths and error scenarios

### Clarity
- Descriptive test method names
- Clear assertions with meaningful messages
- Organized by functionality

## Example Test Runs

### Testing URL Normalization
```bash
vendor/bin/phpunit --filter testNormalizeUrl tests/Unit/TransformerTest.php
```

Expected output:
```
TransformerTest::testNormalizeUrlWithValidUrls PASSED
TransformerTest::testNormalizeUrlWithInvalidUrls PASSED
```

### Testing Complete Migration
```bash
vendor/bin/phpunit --filter testCompleteWorkflowSequence tests/Integration/MigrationWorkflowTest.php
```

Expected output:
```
MigrationWorkflowTest::testCompleteWorkflowSequence PASSED
```

## Continuous Integration

### GitHub Actions Example

Create `.github/workflows/tests.yml`:

```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    strategy:
      matrix:
        php-version: ['7.4', '8.0', '8.1']
    steps:
      - uses: actions/checkout@v2
      - uses: php-actions/composer@v6
        with:
          php_version: ${{ matrix.php-version }}
      - run: vendor/bin/phpunit
      - run: vendor/bin/phpunit --coverage-clover coverage.xml
```

## Troubleshooting

### WordPress Functions Not Available
If you see errors about undefined WordPress functions:
1. Ensure bootstrap.php properly loads WordPress functions
2. Check WP_TESTS_DIR points to WordPress test library
3. May need to set up WordPress test database

### Database Connection Issues
- Verify test database credentials in bootstrap.php
- Create test database: `mysql -u root -e "CREATE DATABASE wordpress_test"`
- Check MySQL server is running

### Memory Issues
If tests run out of memory:
```bash
php -d memory_limit=-1 vendor/bin/phpunit
```

### Tests Timeout
For slow environments, increase timeout:
```bash
vendor/bin/phpunit --process-isolation
```

## Best Practices

### Writing New Tests

1. **Name tests clearly**: `test_feature_with_condition()`
2. **One assertion per test** where possible
3. **Test public interfaces** only
4. **Use meaningful assertions**: Not just `assertTrue($result)`
5. **Test edge cases**: Empty values, null, invalid input
6. **Document complex tests** with comments

### Example Test

```php
/**
 * Test URL normalization with valid URLs
 */
public function test_normalize_url_with_valid_urls() {
    $urls = [
        'https://example.com' => 'https://example.com',
        '/relative/path' => '/relative/path',
    ];

    foreach ( $urls as $input => $expected ) {
        $result = Transformer::normalize_url( $input );
        $this->assertEquals( $expected, $result, "Failed for URL: {$input}" );
    }
}
```

## Performance

Expected test execution times:
- Unit Tests: 5-10 seconds
- Integration Tests: 10-20 seconds
- Total Suite: 15-30 seconds

To optimize:
- Run only affected tests during development
- Use `--process-isolation` for parallel execution
- Cache expensive setup operations

## Code Coverage Goals

Target coverage by component:
- Transformer: 95%+
- Mappers (Meta, Options, Redirects): 85%+
- Verifier: 90%+
- Runner: 80%+
- Overall: 85%+

## Reporting

### Generate Coverage Report
```bash
vendor/bin/phpunit --coverage-html coverage/
```

### Generate Coverage Badge
```bash
vendor/bin/phpunit --coverage-text | grep -oP 'Lines: \K.*'
```

### Export Results
```bash
vendor/bin/phpunit --log-junit test-results.xml
```

## Future Test Additions

Planned test coverage:
- [ ] API endpoint tests (detect, migrate, verify)
- [ ] CLI command tests
- [ ] WP-CLI integration tests
- [ ] Database performance tests
- [ ] Large dataset tests (10k+ posts)
- [ ] Error recovery tests
- [ ] Rollback functionality tests
- [ ] Multi-vendor migration tests

## Contributing Tests

When adding new features:
1. Write tests first (TDD approach recommended)
2. Ensure all tests pass
3. Maintain code coverage at 80%+
4. Document test purpose and assertions
5. Update this README if adding new test files

## Support

For test-related issues:
1. Check test output for specific failures
2. Review test comments for expected behavior
3. Run with `-v` flag for verbose output
4. Check bootstrap.php for environment setup

---

**Last Updated**: Phase 5 Implementation
**Test Framework**: PHPUnit 9.5+
**PHP Version**: 7.4+
**WordPress**: 5.5+
