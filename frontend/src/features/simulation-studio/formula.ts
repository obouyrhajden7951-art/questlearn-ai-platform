/** Évaluateur de formules sans eval() : même grammaire que le serveur (SafeFormula.php). */
const FUNCTIONS: Record<string, (x: number) => number> = {
  sqrt: Math.sqrt, abs: Math.abs, sin: Math.sin, cos: Math.cos, tan: Math.tan, ln: Math.log, exp: Math.exp,
}
const CONSTANTS: Record<string, number> = { pi: Math.PI, e: Math.E }

type Token = { t: 'n' | 'id' | 'op'; v: string }

function tokenize(src: string): Token[] {
  const tokens: Token[] = []
  const re = /\s*(?:(\d+(?:\.\d+)?)|([A-Za-z_][A-Za-z0-9_]*)|([+\-*/^()]))/y
  let pos = 0
  while (pos < src.length) {
    re.lastIndex = pos
    const m = re.exec(src)
    if (!m) {
      if (src.slice(pos).trim() === '') break
      throw new Error('Caractère non autorisé')
    }
    tokens.push(m[1] ? { t: 'n', v: m[1] } : m[2] ? { t: 'id', v: m[2] } : { t: 'op', v: m[3] })
    pos = re.lastIndex
  }
  return tokens
}

/** Retourne null si la formule est invalide ou si le résultat n'est pas un nombre fini. */
export function evaluateFormula(src: string, vars: Record<string, number>): number | null {
  try {
    const tokens = tokenize(src)
    let i = 0
    const isOp = (...ops: string[]) => tokens[i]?.t === 'op' && ops.includes(tokens[i].v)
    const expr = (): number => {
      let l = term()
      while (isOp('+', '-')) l = tokens[i++].v === '+' ? l + term() : l - term()
      return l
    }
    const term = (): number => {
      let l = unary()
      while (isOp('*', '/')) l = tokens[i++].v === '*' ? l * unary() : l / unary()
      return l
    }
    const unary = (): number => (isOp('-') ? (i++, -unary()) : power())
    const power = (): number => {
      const base = primary()
      return isOp('^') ? (i++, Math.pow(base, unary())) : base
    }
    const primary = (): number => {
      const tok = tokens[i++]
      if (!tok) throw new Error('incomplète')
      if (tok.t === 'n') return Number(tok.v)
      if (tok.t === 'op' && tok.v === '(') {
        const v = expr()
        if (!isOp(')')) throw new Error('parenthèse')
        i++
        return v
      }
      if (tok.t === 'id') {
        if (isOp('(')) {
          const fn = FUNCTIONS[tok.v]
          if (!fn) throw new Error('fonction')
          i++
          const v = fn(expr())
          if (!isOp(')')) throw new Error('parenthèse')
          i++
          return v
        }
        return tok.v in CONSTANTS ? CONSTANTS[tok.v] : (vars[tok.v] ?? NaN)
      }
      throw new Error('invalide')
    }
    const result = expr()
    return i === tokens.length && Number.isFinite(result) ? result : null
  } catch {
    return null
  }
}
