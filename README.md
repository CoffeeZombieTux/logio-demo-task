# Product detail service (test assignment)

A controller returning product data as JSON, backed by a switchable data
source (ElasticSearch / MySQL), a pluggable cache (file-based for now) and
a per-product request counter (plain text for now). Every axis is switched
by configuration only — no code changes.

## Requirements

- Docker + Docker Compose (recommended), or PHP >= 8.2 with Composer locally.

## Run

```bash
docker compose up --build
```
The app is served at http://localhost:8080


## Endpoint

`GET /product/{id}` — returns product data as JSON.

| Request                       | Response                                  |
|-------------------------------|-------------------------------------------|
| `/product/{id}` (valid id)    | `200` — product JSON (id always exists)   |
| `/product/` or malformed id   | `400` — `{"error":"Invalid product id."}` |
| any other path                | `404` — `{"error":"Not found."}`          |

A valid id matches `[A-Za-z0-9_.-]{1,64}` — validation of the id format is
a routing concern; the controller itself accepts any non-empty string.

## Configuration

`config/config.php` switches implementations; unknown values fail fast at
bootstrap with a clear error:

- `driver` — `elasticsearch` (default) | `mysql`
- `cache.type` — `file` (a future `redis` becomes one extra `match` arm
  in `public/index.php` plus a ~10-line `RedisCache` adapter);
  `cache.directory` — cache file location (`var/cache` by default)
- `counter.type` — `file`;
  `counter.path` — counter file location (`var/counter/counters.txt`)

## Manual testing walkthrough

1. **Start the app**: `docker compose up --build` and wait for the server
   to listen on port 8080.

2. **Fetch a product**:
   ```bash
   curl http://localhost:8080/product/2
   ```
   Expected: `{"id":"2","name":"Duck Norris","price":99.99,"color":"camo","size":"XL"}`.
   Ids `1`–`5` return predefined ducks; any other id returns a generated
   `Generic Duck #{id}` (per the assignment, a product is always found).

3. **Check the cache**: open `var/cache/2.json` — it holds the same JSON.
   The first request populated it (cache-aside).

4. **Prove the cache is actually used**: modify the cached entry, repeat
   the request from step 2 — the response now returns the edited data,
   i.e. it was served from the cache without touching the database:

5. **Check the counter**: open `var/counter/counters.txt`. After three
   requests to product `2` it contains:
   ```
   2 => 3
   ```
   The counter grows on every request — cache hits included — since it
   tracks interest in a product, not database load.

6. **Switch the data source**: in `config/config.php` change `driver` to
   `'mysql'`, repeat step 2 — same response (data is identical in both
   databases, and the built-in server picks the config change up on the
   next request). A typo in any config value stops the app at bootstrap
   with `Unknown driver/cache type/counter type "..."`.

7. **Error responses**:
   ```bash
   curl -i http://localhost:8080/product/           # 400, invalid id
   curl -i "http://localhost:8080/product/a%20b"    # 400, invalid id
   curl -i http://localhost:8080/anything           # 404, not our route
   ```

8. **Unit tests**:
   ```bash
   docker compose run --rm app composer test
   ```

## Structure

```
config/config.php     — switches: driver, cache backend, counter backend
public/index.php      — composition root + micro-router (stand-in for the framework)
src/Controller/       — ProductController: cache-aside lookup, counter, JSON
src/Repository/       — ProductRepositoryInterface + one adapter per driver
src/Driver/           — driver interfaces from the assignment + fake in-memory
                        drivers (replaced by the real framework drivers in production)
src/Cache/            — CacheInterface (Redis-like get/set semantics) + FileCache
src/Counter/          — CounterInterface + FileCounter (plain text, flock-guarded)
var/cache/            — file cache storage (one JSON file per product)
var/counter/          — request counter storage ("id => count" per line)
tests/                — PHPUnit tests
```

## Design decisions

- **Adapters over drivers.** The two provided driver interfaces are not
  compatible (`findById` vs `findProduct`), so the controller depends on
  its own `ProductRepositoryInterface`; one thin adapter per driver maps
  the calls. Switching the source touches configuration only.
- **Cache writes are atomic** (temp file + `rename()`), so concurrent
  readers never see a partially written entry; no locking is needed because
  all writers store identical data.
- **Counter is crash-safe under concurrency**: the whole read-modify-write
  cycle runs under `flock(LOCK_EX)`, so parallel requests cannot lose
  increments (reproducible via the load check in walkthrough step 5).
  Rewriting the whole file per hit is O(n) — acceptable for the plain-text
  stage; the future step is a `RedisCounter` using atomic `INCR`. The
  increment deliberately stays on the request's critical path — a counter
  failure fails the whole request, per the assignment's workflow; if
  availability ever mattered more than accurate statistics, the increment
  would be wrapped in catch-and-log instead.
- **Cache keys are sanitized** with `rawurlencode()`, so a malicious id
  cannot escape the cache directory (path traversal).
