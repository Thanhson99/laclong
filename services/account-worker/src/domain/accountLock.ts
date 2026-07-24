export class AccountLockRegistry {
  private readonly locked = new Set<string>();

  /** Runs work while holding an in-memory account runtime lock. */
  public async withLock<T>(accountCode: string, work: () => Promise<T>): Promise<T> {
    if (this.locked.has(accountCode)) {
      throw new Error("Account is already locked.");
    }

    this.locked.add(accountCode);
    try {
      return await work();
    } finally {
      this.locked.delete(accountCode);
    }
  }
}
