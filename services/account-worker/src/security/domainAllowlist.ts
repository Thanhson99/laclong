export class DomainAllowlist {
  private readonly hosts: Set<string>;

  public constructor(hosts: string) {
    this.hosts = new Set(hosts.split(",").map((host) => host.trim()).filter(Boolean));
  }

  /** Allows autofill only on HTTPS pages whose host is configured. */
  public allows(rawUrl: string): boolean {
    const url = new URL(rawUrl);

    return url.protocol === "https:" && this.hosts.has(url.hostname);
  }
}
