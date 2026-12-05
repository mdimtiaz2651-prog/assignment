export const profile = {
  name: 'Md. Imtiaz',
  initials: 'MI',
  photo: '/imtiaz-portrait.webp',
  role: 'Full-stack developer',
  location: 'Dhaka, Bangladesh',
  email: 'developerimtiaz75@gmail.com',
  github: 'https://github.com/mdimtiaz2651-prog',
  linkedin: 'https://www.linkedin.com/in/mdimtiaz',
  availability: 'Available for select work',
  intro:
    'I build Laravel APIs and Vue interfaces with a bias for clean architecture, honest status codes, and tests that prove the thing actually works.',
  shortBio:
    'Full-stack developer focused on PHP, Laravel and Vue. I like the part of the job most people skip: authorization boundaries, query scopes, response contracts, and the quiet details that keep a product from falling over.',
}

export const stats = [
  { value: '02', label: 'shipped products' },
  { value: '58', label: 'tests passing' },
  { value: '100%', label: 'API-first builds' },
]

export const projects = [
  {
    id: 'lumen',
    index: '01',
    title: 'Lumen Store',
    subtitle: 'Passwordless commerce, end to end.',
    category: 'E-commerce / Full-stack',
    year: '2026',
    role: 'Solo build — API, database, storefront',
    summary:
      'A complete storefront with OTP sign-in, catalogue, cart, wishlist, checkout, demo payment and order history. Laravel 12 on the back, Vue 3 on the front, no password in sight.',
    description:
      'Lumen Store is a production-shaped ecommerce build: passwordless authentication, a real cart and checkout flow, a demo SSLCommerz payment step, and an order snapshot that survives later catalogue changes.',
    stack: ['Laravel 12', 'PHP 8.2+', 'Vue 3', 'MySQL 8', 'Sanctum', 'Vite'],
    metrics: [
      { value: '16', label: 'feature tests' },
      { value: '87', label: 'assertions' },
      { value: '30', label: 'seeded products' },
    ],
    links: [
      { label: 'Live store', href: 'https://work-2-tuabtlloamufwkjc.prod-runtime.all-hands.dev/', external: true },
      { label: 'GitHub', href: 'https://github.com/mdimtiaz2651-prog/assignment/tree/main', external: true },
    ],
    problem:
      'A storefront has to do three difficult things at once: authenticate without passwords, keep cart and checkout state trustworthy on the server, and never leak which email addresses have accounts.',
    approach: [
      'Six-digit OTPs are hashed with Hash::make(); the database never holds a readable code. Codes expire after five minutes, allow three failed attempts, and enforce a 60-second resend cooldown.',
      'Sanctum personal access tokens protect every private route. Logout revokes the current token, and password recovery deletes all existing tokens so old sessions die.',
      'Cart, wishlist and checkout totals are calculated server-side. The browser can suggest; the API decides.',
      'Every write endpoint has a dedicated Form Request, and every model leaves through an API Resource so a password hash cannot accidentally become JSON.',
    ],
    highlights: [
      'Unknown email and known email return the same response body and status.',
      'Demo SSLCommerz flow with a real order lifecycle and order snapshots.',
      'Vue 3 storefront with responsive catalogue, filters, cart drawer and order pages.',
      'Laravel Pint clean; meaningful commit history from scaffold to docs.',
    ],
  },
  {
    id: 'phd',
    index: '02',
    title: 'PhD Research Tracker',
    subtitle: 'Research operations without the admin problem.',
    category: 'SaaS / Role-based API',
    year: '2026',
    role: 'Solo build — schema, API, policies, Vue SPA',
    summary:
      'A research operations system for PhD candidates and their supervisors. Reading, experiments and writing share one timeline; supervisors see their own students and nobody else\'s.',
    description:
      'A Laravel 12 API and Vue 3 SPA for tracking research items, papers, progress logs and deadlines. The hard part is not CRUD; it is transitive visibility through users.supervisor_id without turning a supervisor into an administrator.',
    stack: ['Laravel 12', 'PHP 8.2+', 'Vue 3', 'MySQL 8', 'Sanctum', 'PHPUnit'],
    metrics: [
      { value: '42', label: 'tests passing' },
      { value: '277', label: 'assertions' },
      { value: '05', label: 'seeded researchers' },
    ],
    links: [
      { label: 'GitHub', href: 'https://github.com/mdimtiaz2651-prog/assignment/tree/phd-tracker', external: true },
    ],
    problem:
      'Supervisors need oversight of the researchers they are responsible for. They are not administrators: another supervisor\'s students must be invisible, even if the caller sends a perfectly shaped request.',
    approach: [
      'Visibility is a query concern. ResearchItem::scopeVisibleTo($user) constrains the SQL query; the controller never fetches everything and filters a collection in PHP.',
      'A ResearchItemPolicy handles the action-level rules. The list endpoint is scoped at the database level, so a hostile researcher token cannot widen its own view.',
      'A record the caller may not see returns 404, not 403. A 403 would confirm the row exists and turn the endpoint into an existence oracle.',
      'Every write uses a Form Request with Rule::in() for enums, a real due date that cannot be in the past, and a researcher_id that must actually belong to a researcher.',
    ],
    highlights: [
      'Transitive supervisor access through users.supervisor_id — no shortcut column on research_items.',
      'Researcher_id in a researcher request body is ignored, not trusted.',
      'Query-count test proves the item list and supervisor dashboard do not develop N+1 queries.',
      'API Resources keep password hashes and tokens out of every response.',
    ],
  },
]

export const labNote = {
  index: '03',
  title: 'This portfolio',
  text: 'Vue 3, Vite, hand-written CSS. No template, no page builder, no component library pretending to be a design system.',
  meta: 'Design & build / 2026',
}

export const stackGroups = [
  {
    index: '01',
    title: 'Backend',
    caption: 'The part that has to be right.',
    items: ['PHP 8.2+', 'Laravel 12', 'Sanctum', 'Eloquent', 'MySQL 8', 'REST APIs'],
  },
  {
    index: '02',
    title: 'Frontend',
    caption: 'The part people actually touch.',
    items: ['Vue 3', 'Vue Router', 'Pinia', 'Vite', 'JavaScript', 'CSS architecture'],
  },
  {
    index: '03',
    title: 'Quality',
    caption: 'The part that lets me sleep.',
    items: ['PHPUnit', 'Laravel Pint', 'Form Requests', 'Policies', 'Postman', 'Git'],
  },
]

export const codeSample = `$items = ResearchItem::query()
    ->visibleTo($user)
    ->with(['researcher', 'papers'])
    ->latest()
    ->paginate(15);

// Visibility lives in the query.
// Not in a controller if-statement.`

export const notes = [
  {
    index: '01',
    tag: 'Security',
    title: '404 is a feature, not a failure.',
    excerpt:
      'When a supervisor asks for another supervisor\'s student record, the safest answer is the same 404 a missing row gets.',
    body: [
      'A 403 confirms that the record exists. That is fine when the caller already knows the record exists, but it is a leak when the caller is probing IDs. A supervisor could learn that item 41 belongs to someone else\'s student without ever seeing the item.',
      'In the PhD Research Tracker, out-of-scope records return 404 through a single authorizeVisible() path. When the caller can see the record but the specific action is forbidden — a supervisor trying to log hours, for example — the API returns 403. At that point the existence of the record is already known, and 403 is the clearer answer.',
      'The important part is consistency. One rule, one place, one status code per situation.',
    ],
  },
  {
    index: '02',
    tag: 'Authentication',
    title: 'Passwordless auth without account enumeration.',
    excerpt:
      'An unknown email and a known email must produce the same body and the same status code. Otherwise login becomes a user directory.',
    body: [
      'Lumen Store requests a six-digit code, hashes it with Hash::make(), and stores only the hash. The code expires after five minutes, allows three failed attempts, and cannot be reused after success.',
      'The response for an unknown email is identical to the response for a real account: same body, same status. The same applies during verification, where a wrong code and an unknown email are deliberately indistinguishable.',
      'A 60-second cooldown on sent_at stops resend abuse, and the route is throttled at five requests per minute. The database never contains a readable one-time code.',
    ],
  },
  {
    index: '03',
    tag: 'Architecture',
    title: 'The query is the authorization boundary.',
    excerpt:
      'Fetching everything and filtering in PHP gives the right JSON today and a slow, leaky endpoint next month.',
    body: [
      'A scopeVisibleTo($user) method on the model constrains the SQL query before any rows leave the database. A policy handles the action-level rules. The controller stays thin.',
      'This matters because authorization written in five controller methods is a rule that will eventually disagree with itself. One scope, one policy, one place to test.',
      'The query-count assertion is the proof: add rows, and the number of queries stays flat. Correctness and performance are not separate features.',
    ],
  },
]

export const principles = [
  'Authorization belongs in the query, not in a controller if-statement.',
  'A response envelope is a contract. Keep it boring and consistent.',
  'Tests are the receipt. If it is not tested, it is not finished.',
  'No secrets in the repository. No readable OTPs in the database.',
]

export const timeline = [
  {
    year: '2026',
    title: 'Lumen Store',
    text: 'Shipped a passwordless ecommerce build with OTP auth, checkout, demo payment and a Vue 3 storefront.',
  },
  {
    year: '2026',
    title: 'PhD Research Tracker',
    text: 'Built a role-scoped research operations API where supervisor visibility is transitive and hostile requests are refused.',
  },
  {
    year: '2025',
    title: 'The Laravel / Vue deep dive',
    text: 'Moved from making pages to designing schemas, policies, query scopes and API contracts.',
  },
  {
    year: '2024',
    title: 'Started building in public',
    text: 'Full-stack projects, small tools, and a habit of writing down what broke and why.',
  },
]
