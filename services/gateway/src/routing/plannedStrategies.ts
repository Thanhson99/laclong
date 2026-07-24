/** Weighted routing is Planned and Not implemented. */
export class WeightedRoutingStrategy {
  public decide(): never {
    throw new Error("Weighted routing is Planned and Not implemented.");
  }
}

/** Least recently used routing is Planned and Not implemented. */
export class LeastRecentlyUsedRoutingStrategy {
  public decide(): never {
    throw new Error("Least recently used routing is Planned and Not implemented.");
  }
}

/** Multi-provider fallback routing is Planned and Not implemented. */
export class FallbackRoutingStrategy {
  public decide(): never {
    throw new Error("Fallback routing is Planned and Not implemented.");
  }
}
