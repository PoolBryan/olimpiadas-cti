import { Component, DestroyRef, computed, inject, signal } from '@angular/core';
import { takeUntilDestroyed } from '@angular/core/rxjs-interop';
import { ActivatedRoute, NavigationEnd, Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { filter } from 'rxjs';

import { AuthService, MenuNode } from '../core/auth.service';

@Component({
  selector: 'app-shell',
  imports: [RouterOutlet, RouterLink, RouterLinkActive],
  templateUrl: './shell.component.html',
})
export class ShellComponent {
  protected auth = inject(AuthService);
  private router = inject(Router);
  private route = inject(ActivatedRoute);

  protected sidebarOpen = signal(window.innerWidth >= 768);
  protected userMenuOpen = signal(false);
  protected openGroup = signal<number | null>(null);
  protected title = signal('Dashboard');
  protected clock = signal('--:--:--');
  protected currentUrl = signal(this.router.url);

  protected menu = computed(() => this.auth.menu());

  constructor() {
    const destroyRef = inject(DestroyRef);

    this.router.events
      .pipe(filter((e) => e instanceof NavigationEnd), takeUntilDestroyed(destroyRef))
      .subscribe(() => {
        this.currentUrl.set(this.router.url);
        this.title.set(this.deepestTitle());
        this.openActiveGroup();
        if (window.innerWidth < 768) this.sidebarOpen.set(false);
        this.userMenuOpen.set(false);
      });
    this.title.set(this.deepestTitle());
    this.openActiveGroup();

    const tick = () => {
      const now = new Date(Date.now() + this.auth.serverOffset());
      this.clock.set(now.toLocaleTimeString('es-PE', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false, timeZone: this.auth.timezone() }));
    };
    tick();
    const timer = setInterval(tick, 1000);
    destroyRef.onDestroy(() => clearInterval(timer));
  }

  protected isActive(node: MenuNode): boolean {
    if (!node.path) return false;
    const url = this.currentUrl().split('?')[0];
    const base = '/' + node.path.split('/')[1];
    return url === node.path || url.startsWith(base + '/') || url === base;
  }

  protected groupActive(node: MenuNode): boolean {
    return (node.children ?? []).some((c) => this.isActive(c));
  }

  protected toggleGroup(node: MenuNode): void {
    this.openGroup.update((g) => (g === node.codmodule ? null : node.codmodule));
  }

  protected logout(): void {
    this.auth.logout();
  }

  protected onImgError(ev: Event): void {
    (ev.target as HTMLImageElement).src = 'img/person.webp';
  }

  private openActiveGroup(): void {
    const active = this.menu().find((m) => this.groupActive(m));
    if (active) this.openGroup.set(active.codmodule);
  }

  private deepestTitle(): string {
    let r = this.route.snapshot;
    let title = 'Dashboard';
    while (r) {
      if (r.data?.['title']) title = r.data['title'];
      r = r.firstChild!;
    }
    return title;
  }
}
