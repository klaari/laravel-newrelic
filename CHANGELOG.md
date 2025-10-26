# Changelog

All notable changes to this project will be documented in this file.

## [1.0.0] - 2024-XX-XX

### Added
- Initial release of Laravel NewRelic package
- Support for Laravel 11 and 12
- NewRelicReporter interface for dependency injection
- AgentNewRelicReporter implementation
- NoOpNewRelicReporter for testing and disabled environments
- NewRelicMiddleware for HTTP request tracking
- NewRelicBackgroundJobMiddleware for background job tracking
- NewRelicExceptionHandler for exception reporting
- NewRelicServiceProvider for Laravel integration
- Configuration file with environment support
- Automatic transaction naming based on routes and GraphQL operations
- Custom parameter tracking
- Exception reporting with filtering
- Testing support with No-Op implementation
