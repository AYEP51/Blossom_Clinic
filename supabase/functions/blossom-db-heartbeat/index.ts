import { Pool } from 'jsr:@db/postgres@0.19.5'

// This endpoint is for cron-job.org only. It never returns clinic records.
// JWT verification is disabled for this function, so the dedicated header
// below is mandatory. Keep its value in Supabase Secrets, never in Git.
const databaseUrl = Deno.env.get('SUPABASE_DB_URL')
const expectedToken = Deno.env.get('BLOSSOM_CRON_TOKEN')
const pool = databaseUrl ? new Pool(databaseUrl, 1, true) : null
const encoder = new TextEncoder()

function tokensMatch(provided: string, expected: string): boolean {
  const left = encoder.encode(provided)
  const right = encoder.encode(expected)
  let difference = left.length ^ right.length

  for (let index = 0; index < Math.max(left.length, right.length); index++) {
    difference |= (left[index] ?? 0) ^ (right[index] ?? 0)
  }

  return difference === 0
}

Deno.serve(async (request: Request) => {
  if (request.method !== 'GET') {
    return new Response('Method not allowed', {
      status: 405,
      headers: { Allow: 'GET', 'Cache-Control': 'no-store' },
    })
  }

  if (!expectedToken || !pool) {
    return new Response('Heartbeat is not configured', {
      status: 503,
      headers: { 'Cache-Control': 'no-store' },
    })
  }

  if (!tokensMatch(request.headers.get('x-blossom-cron-token') ?? '', expectedToken)) {
    return new Response('Unauthorized', {
      status: 401,
      headers: { 'Cache-Control': 'no-store' },
    })
  }

  let connection
  try {
    connection = await pool.connect()
    // Read only a technical Laravel table. Never fetch patient or staff data.
    await connection.queryArray('SELECT 1 FROM public.migrations LIMIT 1')

    return new Response('OK', {
      status: 200,
      headers: { 'Content-Type': 'text/plain; charset=utf-8', 'Cache-Control': 'no-store' },
    })
  } catch (error) {
    console.error('Blossom database heartbeat failed', error)
    return new Response('Database unavailable', {
      status: 503,
      headers: { 'Cache-Control': 'no-store' },
    })
  } finally {
    connection?.release()
  }
})
